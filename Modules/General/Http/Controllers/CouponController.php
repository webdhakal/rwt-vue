<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Exception;
use Illuminate\Http\Request;
use Modules\General\Http\Requests\ApplyCouponRequest;
use Modules\General\Interfaces\CouponRepositoryInterface;
use Modules\General\Http\Requests\CouponRequest;
use Modules\General\Services\CouponService;
use Modules\General\Transformers\CouponCollection;
use Modules\General\Transformers\CouponResource;

class CouponController extends Controller
{
    public function __construct(
        protected CouponRepositoryInterface $couponRepository,
        protected CouponService $couponService
    ) {}

    public function index(Request $request)
    {
        $coupons = $this->couponRepository->all();
        $payload = new CouponCollection($coupons);

        $filters = collect(request()->only(['search', 'status', 'type']))
            ->filter()
            ->toArray();

        $this->setCompact(compact('filters'));

        $this->setView('Backend/Coupon/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $coupon = $this->couponRepository->findOne($id);
        $payload = new CouponResource($coupon);

        return $this->editResponse($payload);
    }

    public function store(CouponRequest $request)
    {
        $coupon = $this->couponRepository->store($request->validated());
        $payload = new CouponResource($coupon);

        return $this->createdResponse($payload);
    }

    public function show($id)
    {
        $coupon = $this->couponRepository->findByUuid($id);
        $payload = new CouponResource($coupon);

        return $this->showResponse($payload);
    }

    public function update(CouponRequest $request, $id)
    {
        $coupon = $this->couponRepository->update($request->validated(), $id);
        $payload = new CouponResource($coupon);

        return $this->updatedResponse($payload);
    }

    public function destroy($id)
    {
        $this->couponRepository->destroy($id);

        $this->setMessage(__('Coupon Delete Success...'));
        return $this->deletedResponse();
    }

    public function apply(ApplyCouponRequest $request)
    {
        $result = $this->couponService->validate(
            $request->code,
            $request->cart_total,
            $request->auth,
            // $request->cart_items ?? [],
            $request->variants ?? []
        );

        if (!$result['valid']) {
            return $this->customErrorResponse($result['message'], 422);
        }

        $this->setMessage($result['message']);

        return $this->successResponse([
            'id'        => $result['coupon']->uuid,
            'discount'  => $result['discount'],
            'code'      => $result['coupon']->code,
            'type'      => $result['coupon']->type,
            'value'     => $result['coupon']->value,
            'new_total' => max(0, $request->cart_total - $result['discount']),
        ]);
    }

    public function validate(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $coupon = $this->couponService->findByCode($request->code);

        if (!$coupon) {
            return response()->json(['valid' => false, 'message' => 'Coupon not found.'], 404);
        }

        $this->setMessage($coupon->isValid() ? 'Coupon is valid.' : 'Coupon is not valid.');

        return $this->successResponse([
            'valid'            => $coupon->isValid(),
            'code'             => $coupon->code,
            'type'             => $coupon->type,
            'value'            => $coupon->value,
            'min_order_amount' => $coupon->min_order_amount,
            'expires_at'       => $coupon->expires_at,
        ]);
    }

    public function remove(Request $request)
    {
        $request->session()->forget('applied_coupon');

        $this->setMessage('Coupon removed successfully.');

        return $this->deletedResponse();
    }

    public function generateCode()
    {
        return $this->successResponse([
            'code' => $this->couponService->generateCode()
        ]);
    }

    public function userCoupons(Request $request)
    {
        $user = $request->user();
        $cartTotal = $request->get('cart_total', 0);
        $cartItems = $request->get('cart_items', []);

        $available = $user->getAvailableCoupons($cartTotal, $cartItems);
        $used = $user->getRecentCouponUsages(10);

        return $this->successResponse([
            'available'     => $available,
            'recently_used' => $used,
            'total_savings' => $user->getTotalSavingsFromCoupons(),
        ]);
    }

    public function statistics()
    {
        $statistics = $this->couponRepository->statistics();

        return $this->successResponse($statistics);
    }
}

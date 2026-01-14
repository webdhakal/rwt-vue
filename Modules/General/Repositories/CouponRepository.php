<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CouponRepositoryInterface;
use Modules\General\Entities\Coupon;
use App\Base\BaseRepository;

class CouponRepository extends BaseRepository implements CouponRepositoryInterface
{
    public function __construct(Coupon $model)
    {
        parent::__construct($model);
    }

    public function apply($coupon, $user, $orderId, $discountAmount)
    {
        return $this->model->apply($coupon, $user, $orderId, $discountAmount);
    }

    public function validate($code, $cartTotal, $user = null, $cartItems = [])
    {
        return $this->model->validate($code, $cartTotal, $user, $cartItems);
    }

    public function remove($orderId)
    {
        return $this->model->remove($orderId);
    }

    public function toggleStatus($coupon)
    {
        return $this->model->toggleStatus($coupon);
    }

    public function userCoupons($user)
    {
        return $this->model->userCoupons($user);
    }

    public function statistics()
    {
        $statistics = [
            'total_coupons'        => $this->model->count(),
            'active_coupons'       => $this->model->active()->count(),
            'total_usages'         => $this->model->sum('times_used'),
            'total_discount_given' => $this->model->usages()->sum('discount_amount') ?? 0,
            'most_used'            => $this->model->orderByDesc('times_used')->limit(5)->get(['id', 'code', 'times_used']),
            'expiring_soon'        => $this->model->active()
                ->whereBetween('expires_at', [now(), now()->addDays(7)])
                ->get(['id', 'code', 'expires_at']),
        ];

        return $statistics;
    }
}

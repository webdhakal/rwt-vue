<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\CouponUsageRepositoryInterface;
use Modules\General\Http\Requests\CouponUsageRequest;
use Modules\General\Transformers\CouponUsageCollection;
use Modules\General\Transformers\CouponUsageResource;

class CouponUsageController extends Controller
{
    public function __construct(protected CouponUsageRepositoryInterface $couponusageRepository) {}

    public function index()
    {
        $couponUsages = $this->couponusageRepository->all();
        $payload = new CouponUsageCollection($couponUsages);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $couponusage = $this->couponusageRepository->findOne($id);
        $payload = new CouponUsageResource($couponusage);

        return $this->editResponse($payload);
    }

    public function store(CouponUsageRequest $request)
    {
        $couponusage = $this->couponusageRepository->store($request);
        $payload = new CouponUsageResource($couponusage);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $couponusage = $this->couponusageRepository->findByUuid($uuid);
        $payload = new CouponUsageResource($couponusage);

        return $this->showResponse($payload);
    }

    public function update(CouponUsageRequest $request, $uuid)
    {
        $couponusage = $this->couponusageRepository->update($request, $uuid);
        $payload = new CouponUsageResource($couponusage);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->couponusageRepository->destroy($uuid);

        $this->setMessage(__('CouponUsage Delete Success...'));
        return $this->deletedResponse();
    }
}
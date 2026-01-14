<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\RefundRequestRepositoryInterface;
use Modules\Ecommerce\Http\Requests\RefundRequestRequest;
use Modules\Ecommerce\Transformers\RefundRequestCollection;
use Modules\Ecommerce\Transformers\RefundRequestResource;

class RefundRequestController extends Controller
{
    public function __construct(protected RefundRequestRepositoryInterface $refundRequestRepository) {}

    public function index()
    {
        $refundRequests = $this->refundRequestRepository->all();
        $payload = new RefundRequestCollection($refundRequests);

        return $this->listResponse($payload);
    }

    public function store(RefundRequestRequest $request)
    {
        $refundRequest = $this->refundRequestRepository->store($request);
        $payload = new RefundRequestResource($refundRequest);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $refundRequest = $this->refundRequestRepository->findByUuid($uuid);
        $payload = new RefundRequestResource($refundRequest);

        return $this->showResponse($payload);
    }

    public function update(RefundRequestRequest $request, $uuid)
    {
        $refundRequest = $this->refundRequestRepository->update($request, $uuid);
        $payload = new RefundRequestResource($refundRequest);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->refundRequestRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

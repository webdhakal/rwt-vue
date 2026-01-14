<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\RefundReasonRepositoryInterface;
use Modules\Ecommerce\Http\Requests\RefundReasonRequest;
use Modules\Ecommerce\Transformers\RefundReasonCollection;
use Modules\Ecommerce\Transformers\RefundReasonResource;

class RefundReasonController extends Controller
{
    public function __construct(protected RefundReasonRepositoryInterface $refundreasonRepository) {}

    public function index()
    {
        $refundreasons = $this->refundreasonRepository->all();
        $payload = new RefundReasonCollection($refundreasons);

        return $this->listResponse($payload);
    }

    public function store(RefundReasonRequest $request)
    {
        $refundreason = $this->refundreasonRepository->store($request);
        $payload = new RefundReasonResource($refundreason);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $refundreason = $this->refundreasonRepository->findByUuid($uuid);
        $payload = new RefundReasonResource($refundreason);

        return $this->showResponse($payload);
    }

    public function update(RefundReasonRequest $request, $uuid)
    {
        $refundreason = $this->refundreasonRepository->update($request, $uuid);
        $payload = new RefundReasonResource($refundreason);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->refundreasonRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\RefundReasonRepositoryInterface;
use Modules\General\Http\Requests\RefundReasonRequest;
use Modules\General\Transformers\RefundReasonCollection;
use Modules\General\Transformers\RefundReasonResource;

class RefundReasonController extends Controller
{
    public function __construct(protected RefundReasonRepositoryInterface $refundreasonRepository) {}

    public function index()
    {
        $refundreasons = $this->refundreasonRepository->all();
        $payload = new RefundReasonCollection($refundreasons);

        $this->setView('Backend/RefundReason/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        $this->setView('Backend/RefundReason/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $refundreason = $this->refundreasonRepository->findOne($id);
        $payload = new RefundReasonResource($refundreason);

        $this->setView('Backend/RefundReason/Edit');
        return $this->editResponse($payload);
    }

    public function store(RefundReasonRequest $request)
    {
        $refundreason = $this->refundreasonRepository->store($request);
        $payload = new RefundReasonResource($refundreason);

        $this->setRoute('admin.refundreasons.index');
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

        $this->setRoute('admin.refundreasons.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->refundreasonRepository->destroy($uuid);

        $this->setMessage(__('RefundReason Delete Success...'));
        return $this->deletedResponse();
    }
}
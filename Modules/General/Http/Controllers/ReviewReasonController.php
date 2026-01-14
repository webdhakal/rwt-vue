<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\ReviewReasonRepositoryInterface;
use Modules\General\Http\Requests\ReviewReasonRequest;
use Modules\General\Transformers\ReviewReasonCollection;
use Modules\General\Transformers\ReviewReasonResource;

class ReviewReasonController extends Controller
{
    public function __construct(protected ReviewReasonRepositoryInterface $reviewreasonRepository) {}

    public function index()
    {
        $reviewreasons = $this->reviewreasonRepository->all();
        $payload = new ReviewReasonCollection($reviewreasons);

        $this->setView('Backend/ReviewReason/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        $this->setView('Backend/ReviewReason/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $reviewreason = $this->reviewreasonRepository->findOne($id);
        $payload = new ReviewReasonResource($reviewreason);

        $this->setView('Backend/ReviewReason/Edit');
        return $this->editResponse($payload);
    }

    public function store(ReviewReasonRequest $request)
    {
        $reviewreason = $this->reviewreasonRepository->store($request);
        $payload = new ReviewReasonResource($reviewreason);

        $this->setRoute('admin.reviewreasons.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $reviewreason = $this->reviewreasonRepository->findByUuid($uuid);
        $payload = new ReviewReasonResource($reviewreason);

        return $this->showResponse($payload);
    }

    public function update(ReviewReasonRequest $request, $uuid)
    {
        $reviewreason = $this->reviewreasonRepository->update($request, $uuid);
        $payload = new ReviewReasonResource($reviewreason);

        $this->setRoute('admin.reviewreasons.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->reviewreasonRepository->destroy($uuid);

        $this->setMessage(__('ReviewReason Delete Success...'));
        return $this->deletedResponse();
    }
}
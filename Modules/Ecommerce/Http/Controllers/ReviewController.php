<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ReviewRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ReviewRequest;
use Modules\Ecommerce\Transformers\ReviewCollection;
use Modules\Ecommerce\Transformers\ReviewResource;

class ReviewController extends Controller
{
    public function __construct(protected ReviewRepositoryInterface $reviewRepository) {}

    public function index()
    {
        $reviews = $this->reviewRepository->all();
        $payload = new ReviewCollection($reviews);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $review = $this->reviewRepository->findOne($id);
        $payload = new ReviewResource($review);

        return $this->editResponse($payload);
    }

    public function store(ReviewRequest $request)
    {
        $review = $this->reviewRepository->store($request);
        $payload = new ReviewResource($review);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $review = $this->reviewRepository->findByUuid($uuid);
        $payload = new ReviewResource($review);

        return $this->showResponse($payload);
    }

    public function update(ReviewRequest $request, $uuid)
    {
        $review = $this->reviewRepository->update($request, $uuid);
        $payload = new ReviewResource($review);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->reviewRepository->destroy($uuid);

        $this->setMessage(__('Review Delete Success...'));
        return $this->deletedResponse();
    }
}
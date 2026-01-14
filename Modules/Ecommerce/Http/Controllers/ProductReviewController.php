<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProductReviewRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductReviewRequest;
use Modules\Ecommerce\Transformers\ProductReviewCollection;
use Modules\Ecommerce\Transformers\ProductReviewResource;

class ProductReviewController extends Controller
{
    public function __construct(protected ProductReviewRepositoryInterface $productreviewRepository) {}

    public function index()
    {
        $productreviews = $this->productreviewRepository->all();
        $payload = new ProductReviewCollection($productreviews);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $productreview = $this->productreviewRepository->findOne($id);
        $payload = new ProductReviewResource($productreview);

        return $this->editResponse($payload);
    }

    public function store(ProductReviewRequest $request)
    {
        $productreview = $this->productreviewRepository->store($request);
        $payload = new ProductReviewResource($productreview);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productreview = $this->productreviewRepository->findByUuid($uuid);
        $payload = new ProductReviewResource($productreview);

        return $this->showResponse($payload);
    }

    public function update(ProductReviewRequest $request, $uuid)
    {
        $productreview = $this->productreviewRepository->update($request, $uuid);
        $payload = new ProductReviewResource($productreview);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productreviewRepository->destroy($uuid);

        $this->setMessage(__('ProductReview Delete Success...'));
        return $this->deletedResponse();
    }
}

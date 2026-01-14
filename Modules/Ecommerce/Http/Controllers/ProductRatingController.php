<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProductRatingRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductRatingRequest;
use Modules\Ecommerce\Transformers\ProductRatingCollection;
use Modules\Ecommerce\Transformers\ProductRatingResource;

class ProductRatingController extends Controller
{
    public function __construct(protected ProductRatingRepositoryInterface $productratingRepository) {}

    public function index()
    {
        $productratings = $this->productratingRepository->all();
        $payload = new ProductRatingCollection($productratings);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $productrating = $this->productratingRepository->findOne($id);
        $payload = new ProductRatingResource($productrating);

        return $this->editResponse($payload);
    }

    public function store(ProductRatingRequest $request)
    {
        $productrating = $this->productratingRepository->store($request);
        $payload = new ProductRatingResource($productrating);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productrating = $this->productratingRepository->findByUuid($uuid);
        $payload = new ProductRatingResource($productrating);

        return $this->showResponse($payload);
    }

    public function update(ProductRatingRequest $request, $uuid)
    {
        $productrating = $this->productratingRepository->update($request, $uuid);
        $payload = new ProductRatingResource($productrating);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productratingRepository->destroy($uuid);

        $this->setMessage(__('ProductRating Delete Success...'));
        return $this->deletedResponse();
    }
}
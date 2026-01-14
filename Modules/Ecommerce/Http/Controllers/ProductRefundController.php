<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProductRefundRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductRefundRequest;
use Modules\Ecommerce\Transformers\ProductRefundCollection;
use Modules\Ecommerce\Transformers\ProductRefundResource;

class ProductRefundController extends Controller
{
    public function __construct(protected ProductRefundRepositoryInterface $productrefundRepository) {}

    public function index()
    {
        $productrefunds = $this->productrefundRepository->all();
        $payload = new ProductRefundCollection($productrefunds);

        return $this->listResponse($payload);
    }

    public function store(ProductRefundRequest $request)
    {
        $productrefund = $this->productrefundRepository->store($request);
        $payload = new ProductRefundResource($productrefund);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productrefund = $this->productrefundRepository->findByUuid($uuid);
        $payload = new ProductRefundResource($productrefund);

        return $this->showResponse($payload);
    }

    public function update(ProductRefundRequest $request, $uuid)
    {
        $productrefund = $this->productrefundRepository->update($request, $uuid);
        $payload = new ProductRefundResource($productrefund);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productrefundRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

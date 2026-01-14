<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProductAttributeRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductAttributeRequest;
use Modules\Ecommerce\Transformers\ProductAttributeCollection;
use Modules\Ecommerce\Transformers\ProductAttributeResource;

class ProductAttributeController extends Controller
{
    public function __construct(protected ProductAttributeRepositoryInterface $productattributeRepository) {}

    public function index()
    {
        $productAttributes = $this->productattributeRepository->all();
        $payload = new ProductAttributeCollection($productAttributes);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $productattribute = $this->productattributeRepository->findOne($id);
        $payload = new ProductAttributeResource($productattribute);

        return $this->editResponse($payload);
    }

    public function store(ProductAttributeRequest $request)
    {
        $productattribute = $this->productattributeRepository->store($request);
        $payload = new ProductAttributeResource($productattribute);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productattribute = $this->productattributeRepository->findByUuid($uuid);
        $payload = new ProductAttributeResource($productattribute);

        return $this->showResponse($payload);
    }

    public function update(ProductAttributeRequest $request, $uuid)
    {
        $productattribute = $this->productattributeRepository->update($request, $uuid);
        $payload = new ProductAttributeResource($productattribute);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productattributeRepository->destroy($uuid);

        $this->setMessage(__('ProductAttribute Delete Success...'));
        return $this->deletedResponse();
    }
}

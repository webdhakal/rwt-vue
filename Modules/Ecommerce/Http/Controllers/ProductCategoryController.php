<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProductCategoryRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductCategoryRequest;
use Modules\Ecommerce\Transformers\ProductCategoryCollection;
use Modules\Ecommerce\Transformers\ProductCategoryResource;

class ProductCategoryController extends Controller
{
    public function __construct(protected ProductCategoryRepositoryInterface $productcategoryRepository) {}

    public function index()
    {
        $productcategorys = $this->productcategoryRepository->all();
        $payload = new ProductCategoryCollection($productcategorys);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $productcategory = $this->productcategoryRepository->findOne($id);
        $payload = new ProductCategoryResource($productcategory);

        return $this->editResponse($payload);
    }

    public function store(ProductCategoryRequest $request)
    {
        $productcategory = $this->productcategoryRepository->store($request);
        $payload = new ProductCategoryResource($productcategory);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productcategory = $this->productcategoryRepository->findByUuid($uuid);
        $payload = new ProductCategoryResource($productcategory);

        return $this->showResponse($payload);
    }

    public function update(ProductCategoryRequest $request, $uuid)
    {
        $productcategory = $this->productcategoryRepository->update($request, $uuid);
        $payload = new ProductCategoryResource($productcategory);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productcategoryRepository->destroy($uuid);

        $this->setMessage(__('ProductCategory Delete Success...'));
        return $this->deletedResponse();
    }
}
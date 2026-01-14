<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProductUomRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductUomRequest;
use Modules\Ecommerce\Transformers\ProductUomCollection;
use Modules\Ecommerce\Transformers\ProductUomResource;

class ProductUomController extends Controller
{
    public function __construct(protected ProductUomRepositoryInterface $productuomRepository) {}

    public function index()
    {
        $productUoms = $this->productuomRepository->all();
        $payload = new ProductUomCollection($productUoms);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $productuom = $this->productuomRepository->findOne($id);
        $payload = new ProductUomResource($productuom);

        return $this->editResponse($payload);
    }

    public function store(ProductUomRequest $request)
    {
        $productuom = $this->productuomRepository->store($request);
        $payload = new ProductUomResource($productuom);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productuom = $this->productuomRepository->findByUuid($uuid);
        $payload = new ProductUomResource($productuom);

        return $this->showResponse($payload);
    }

    public function update(ProductUomRequest $request, $uuid)
    {
        $productuom = $this->productuomRepository->update($request, $uuid);
        $payload = new ProductUomResource($productuom);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productuomRepository->destroy($uuid);

        $this->setMessage(__('ProductUom Delete Success...'));
        return $this->deletedResponse();
    }
}
<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\BrandRepositoryInterface;
use Modules\Ecommerce\Http\Requests\BrandRequest;
use Modules\Ecommerce\Transformers\BrandCollection;
use Modules\Ecommerce\Transformers\BrandResource;

class BrandController extends Controller
{
    public function __construct(protected BrandRepositoryInterface $brandRepository) {}

    public function index()
    {
        $brands = $this->brandRepository->all();
        $payload = new BrandCollection($brands);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $brand = $this->brandRepository->findOne($id);
        $payload = new BrandResource($brand);

        return $this->editResponse($payload);
    }

    public function store(BrandRequest $request)
    {
        $brand = $this->brandRepository->store($request);
        $payload = new BrandResource($brand);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $brand = $this->brandRepository->findByUuid($uuid);
        $payload = new BrandResource($brand);

        return $this->showResponse($payload);
    }

    public function update(BrandRequest $request, $uuid)
    {
        $brand = $this->brandRepository->update($request, $uuid);
        $payload = new BrandResource($brand);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->brandRepository->destroy($uuid);

        $this->setMessage(__('Brand Delete Success...'));
        return $this->deletedResponse();
    }
}
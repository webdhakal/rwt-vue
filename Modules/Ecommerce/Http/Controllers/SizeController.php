<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\SizeRepositoryInterface;
use Modules\Ecommerce\Http\Requests\SizeRequest;
use Modules\Ecommerce\Transformers\SizeCollection;
use Modules\Ecommerce\Transformers\SizeResource;

class SizeController extends Controller
{
    public function __construct(protected SizeRepositoryInterface $sizeRepository) {}

    public function index()
    {
        $sizes = $this->sizeRepository->all();
        $payload = new SizeCollection($sizes);

        return $this->listResponse($payload);
    }

    public function store(SizeRequest $request)
    {
        $size = $this->sizeRepository->store($request);
        $payload = new SizeResource($size);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $size = $this->sizeRepository->findByUuid($uuid);
        $payload = new SizeResource($size);

        return $this->showResponse($payload);
    }

    public function update(SizeRequest $request, $uuid)
    {
        $size = $this->sizeRepository->update($request, $uuid);
        $payload = new SizeResource($size);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->sizeRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\UnitRepositoryInterface;
use Modules\Ecommerce\Http\Requests\UnitRequest;
use Modules\Ecommerce\Transformers\UnitCollection;
use Modules\Ecommerce\Transformers\UnitResource;

class UnitController extends Controller
{
    public function __construct(protected UnitRepositoryInterface $unitRepository) {}

    public function index()
    {
        $units = $this->unitRepository->all();
        $payload = new UnitCollection($units);

        return $this->listResponse($payload);
    }

    public function store(UnitRequest $request)
    {
        $unit = $this->unitRepository->store($request);
        $payload = new UnitResource($unit);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $unit = $this->unitRepository->findByUuid($uuid);
        $payload = new UnitResource($unit);

        return $this->showResponse($payload);
    }

    public function update(UnitRequest $request, $uuid)
    {
        $unit = $this->unitRepository->update($request, $uuid);
        $payload = new UnitResource($unit);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->unitRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }

    public function restore($uuid)
    {
        if ($this->unitRepository->restoreByUuid($uuid)) {
            return $this->restoredResponse($uuid);
        }

        return $this->notFoundResponse($uuid);
    }

    public function forceDelete($uuid)
    {
        if ($this->unitRepository->forceDeleteByUuid($uuid)) {
            return $this->forceDeletedResponse($uuid);
        }

        return $this->notFoundResponse($uuid);
    }
}

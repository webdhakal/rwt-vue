<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\VehicleTypeRepositoryInterface;
use Modules\Ecommerce\Http\Requests\VehicleTypeRequest;
use Modules\Ecommerce\Transformers\VehicleTypeCollection;
use Modules\Ecommerce\Transformers\VehicleTypeResource;

class VehicleTypeController extends Controller
{
    public function __construct(protected VehicleTypeRepositoryInterface $vehicletypeRepository) {}

    public function index()
    {
        $vehicletypes = $this->vehicletypeRepository->all();
        $payload = new VehicleTypeCollection($vehicletypes);

        return $this->listResponse($payload);
    }

    public function store(VehicleTypeRequest $request)
    {
        $vehicletype = $this->vehicletypeRepository->store($request);
        $payload = new VehicleTypeResource($vehicletype);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $vehicletype = $this->vehicletypeRepository->findByUuid($uuid);
        $payload = new VehicleTypeResource($vehicletype);

        return $this->showResponse($payload);
    }

    public function update(VehicleTypeRequest $request, $uuid)
    {
        $vehicletype = $this->vehicletypeRepository->update($request, $uuid);
        $payload = new VehicleTypeResource($vehicletype);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->vehicletypeRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

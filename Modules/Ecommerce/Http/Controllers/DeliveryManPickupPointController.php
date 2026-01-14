<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\DeliveryManPickupPointRepositoryInterface;
use Modules\Ecommerce\Http\Requests\DeliveryManPickupPointRequest;
use Modules\Ecommerce\Transformers\DeliveryManPickupPointCollection;
use Modules\Ecommerce\Transformers\DeliveryManPickupPointResource;

class DeliveryManPickupPointController extends Controller
{
    public function __construct(protected DeliveryManPickupPointRepositoryInterface $deliveryManPickupPointRepository) {}

    public function index()
    {
        $deliveryManPickupPoints = $this->deliveryManPickupPointRepository->all();
        $payload = new DeliveryManPickupPointCollection($deliveryManPickupPoints);

        return $this->listResponse($payload);
    }

    public function store(DeliveryManPickupPointRequest $request)
    {
        $deliveryManPickupPoint = $this->deliveryManPickupPointRepository->store($request);
        $payload = new DeliveryManPickupPointResource($deliveryManPickupPoint);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $deliveryManPickupPoint = $this->deliveryManPickupPointRepository->findByUuid($uuid);
        $payload = new DeliveryManPickupPointResource($deliveryManPickupPoint);

        return $this->showResponse($payload);
    }

    public function update(DeliveryManPickupPointRequest $request, $uuid)
    {
        $deliveryManPickupPoint = $this->deliveryManPickupPointRepository->update($request, $uuid);
        $payload = new DeliveryManPickupPointResource($deliveryManPickupPoint);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->deliveryManPickupPointRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

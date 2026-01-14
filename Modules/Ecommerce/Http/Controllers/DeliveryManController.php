<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\DeliveryManRepositoryInterface;
use Modules\Ecommerce\Http\Requests\DeliveryManRequest;
use Modules\Ecommerce\Transformers\DeliveryManCollection;
use Modules\Ecommerce\Transformers\DeliveryManResource;

class DeliveryManController extends Controller
{
    public function __construct(protected DeliveryManRepositoryInterface $deliveryManRepository) {}

    public function index()
    {
        $deliveryMans = $this->deliveryManRepository->all();
        $payload = new DeliveryManCollection($deliveryMans);

        return $this->listResponse($payload);
    }

    public function store(DeliveryManRequest $request)
    {
        $deliveryMan = $this->deliveryManRepository->store($request);
        $payload = new DeliveryManResource($deliveryMan);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $deliveryMan = $this->deliveryManRepository->findByUuid($uuid);
        $payload = new DeliveryManResource($deliveryMan);

        return $this->showResponse($payload);
    }

    public function update(DeliveryManRequest $request, $uuid)
    {
        $deliveryMan = $this->deliveryManRepository->update($request, $uuid);
        $payload = new DeliveryManResource($deliveryMan);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->deliveryManRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

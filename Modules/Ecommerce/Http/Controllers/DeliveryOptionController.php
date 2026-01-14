<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\DeliveryOptionRepositoryInterface;
use Modules\Ecommerce\Http\Requests\DeliveryOptionRequest;
use Modules\Ecommerce\Transformers\DeliveryOptionCollection;
use Modules\Ecommerce\Transformers\DeliveryOptionResource;

class DeliveryOptionController extends Controller
{
    public function __construct(protected DeliveryOptionRepositoryInterface $deliveryOptionRepository) {}

    public function index()
    {
        $deliveryOptions = $this->deliveryOptionRepository->all();
        $payload = new DeliveryOptionCollection($deliveryOptions);

        return $this->listResponse($payload);
    }

    public function store(DeliveryOptionRequest $request)
    {
        $deliveryOption = $this->deliveryOptionRepository->store($request);
        $payload = new DeliveryOptionResource($deliveryOption);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $deliveryOption = $this->deliveryOptionRepository->findByUuid($uuid);
        $payload = new DeliveryOptionResource($deliveryOption);

        return $this->showResponse($payload);
    }

    public function update(DeliveryOptionRequest $request, $uuid)
    {
        $deliveryOption = $this->deliveryOptionRepository->update($request, $uuid);
        $payload = new DeliveryOptionResource($deliveryOption);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->deliveryOptionRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

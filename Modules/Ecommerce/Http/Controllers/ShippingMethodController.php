<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ShippingMethodRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ShippingMethodRequest;
use Modules\Ecommerce\Transformers\ShippingMethodCollection;
use Modules\Ecommerce\Transformers\ShippingMethodResource;

class ShippingMethodController extends Controller
{
    public function __construct(protected ShippingMethodRepositoryInterface $shippingmethodRepository) {}

    public function index()
    {
        $shippingmethods = $this->shippingmethodRepository->all();
        $payload = new ShippingMethodCollection($shippingmethods);

        return $this->listResponse($payload);
    }

    public function store(ShippingMethodRequest $request)
    {
        $shippingmethod = $this->shippingmethodRepository->store($request);
        $payload = new ShippingMethodResource($shippingmethod);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $shippingmethod = $this->shippingmethodRepository->findByUuid($uuid);
        $payload = new ShippingMethodResource($shippingmethod);

        return $this->showResponse($payload);
    }

    public function update(ShippingMethodRequest $request, $uuid)
    {
        $shippingmethod = $this->shippingmethodRepository->update($request, $uuid);
        $payload = new ShippingMethodResource($shippingmethod);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->shippingmethodRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}

<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ShippingClassRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ShippingClassRequest;
use Modules\Ecommerce\Transformers\ShippingClassCollection;
use Modules\Ecommerce\Transformers\ShippingClassResource;

class ShippingClassController extends Controller
{
    public function __construct(protected ShippingClassRepositoryInterface $shippingclassRepository) {}

    public function index()
    {
        $shippingClasses = $this->shippingclassRepository->all();
        $payload = new ShippingClassCollection($shippingClasses);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $shippingclass = $this->shippingclassRepository->findOne($id);
        $payload = new ShippingClassResource($shippingclass);

        return $this->editResponse($payload);
    }

    public function store(ShippingClassRequest $request)
    {
        $shippingclass = $this->shippingclassRepository->store($request);
        $payload = new ShippingClassResource($shippingclass);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $shippingclass = $this->shippingclassRepository->findByUuid($uuid);
        $payload = new ShippingClassResource($shippingclass);

        return $this->showResponse($payload);
    }

    public function update(ShippingClassRequest $request, $uuid)
    {
        $shippingclass = $this->shippingclassRepository->update($request, $uuid);
        $payload = new ShippingClassResource($shippingclass);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->shippingclassRepository->destroy($uuid);

        $this->setMessage(__('ShippingClass Delete Success...'));
        return $this->deletedResponse();
    }
}

<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Modules\General\Interfaces\AddressRepositoryInterface;
use Modules\General\Http\Requests\AddressRequest;
use Modules\General\Transformers\AddressCollection;
use Modules\General\Transformers\AddressResource;

class AddressController extends Controller
{
    public function __construct(protected AddressRepositoryInterface $addressRepository) {}

    public function index()
    {
        $addresss = $this->addressRepository->all();
        $payload = new AddressCollection($addresss);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $address = $this->addressRepository->findOne($id);
        $payload = new AddressResource($address);

        return $this->editResponse($payload);
    }

    public function store(AddressRequest $request)
    {
        $address = $this->addressRepository->store($request);
        $payload = new AddressResource($address);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $address = $this->addressRepository->findByUuid($uuid);
        $payload = new AddressResource($address);

        return $this->showResponse($payload);
    }

    public function update(AddressRequest $request, $uuid)
    {
        $address = $this->addressRepository->update($request, $uuid);
        $payload = new AddressResource($address);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->addressRepository->destroy($uuid);

        $this->setMessage(__('Address Delete Success...'));
        return $this->deletedResponse();
    }

    // public function getOrderAddresses(Request $request)
    // {
    //     $orderAddresses = $this->addressRepository->getOrderAddresses($request);
    //     $payload = AddressResource::collection($orderAddresses);

    //     $this->setMessage('Order addresses retrieved successfully');
    //     return $this->successResponse($payload);
    // }
}

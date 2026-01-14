<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\VendorRepositoryInterface;
use Modules\Admin\Http\Requests\VendorRequest;
use Modules\Admin\Transformers\VendorCollection;
use Modules\Admin\Transformers\VendorResource;

class VendorController extends Controller
{
    public function __construct(protected VendorRepositoryInterface $vendorRepository) {}

    public function index()
    {
        $vendors = $this->vendorRepository->all();
        $payload = new VendorCollection($vendors);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $vendor = $this->vendorRepository->findOne($id);
        $payload = new VendorResource($vendor);

        return $this->editResponse($payload);
    }

    public function store(VendorRequest $request)
    {
        $vendor = $this->vendorRepository->store($request);
        $payload = new VendorResource($vendor);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $vendor = $this->vendorRepository->findByUuid($uuid);
        $payload = new VendorResource($vendor);

        return $this->showResponse($payload);
    }

    public function update(VendorRequest $request, $uuid)
    {
        $vendor = $this->vendorRepository->update($request, $uuid);
        $payload = new VendorResource($vendor);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->vendorRepository->destroy($uuid);

        $this->setMessage(__('Vendor Delete Success...'));

        $payload = [
            'id' => $uuid
        ];

        return $this->deletedResponse($payload);
    }
}

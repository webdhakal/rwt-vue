<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\VendorCommissionRepositoryInterface;
use Modules\Admin\Http\Requests\VendorCommissionRequest;
use Modules\Admin\Transformers\VendorCommissionCollection;
use Modules\Admin\Transformers\VendorCommissionResource;

class VendorCommissionController extends Controller
{
    public function __construct(protected VendorCommissionRepositoryInterface $vendorcommissionRepository) {}

    public function index()
    {
        $vendorCommissions = $this->vendorcommissionRepository->all();
        $payload = new VendorCommissionCollection($vendorCommissions);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $vendorcommission = $this->vendorcommissionRepository->findOne($id);
        $payload = new VendorCommissionResource($vendorcommission);

        return $this->editResponse($payload);
    }

    public function store(VendorCommissionRequest $request)
    {
        $vendorcommission = $this->vendorcommissionRepository->store($request);
        $payload = new VendorCommissionResource($vendorcommission);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $vendorcommission = $this->vendorcommissionRepository->findByUuid($uuid);
        $payload = new VendorCommissionResource($vendorcommission);

        return $this->showResponse($payload);
    }

    public function update(VendorCommissionRequest $request, $uuid)
    {
        $vendorcommission = $this->vendorcommissionRepository->update($request, $uuid);
        $payload = new VendorCommissionResource($vendorcommission);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->vendorcommissionRepository->destroy($uuid);

        $this->setMessage(__('VendorCommission Delete Success...'));
        return $this->deletedResponse();
    }
}
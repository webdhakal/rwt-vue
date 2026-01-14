<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\VendorBankRepositoryInterface;
use Modules\Admin\Http\Requests\VendorBankRequest;
use Modules\Admin\Transformers\VendorBankCollection;
use Modules\Admin\Transformers\VendorBankResource;

class VendorBankController extends Controller
{
    public function __construct(protected VendorBankRepositoryInterface $vendorbankRepository) {}

    public function index()
    {
        $vendorBanks = $this->vendorbankRepository->all();
        $payload = new VendorBankCollection($vendorBanks);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $vendorbank = $this->vendorbankRepository->findOne($id);
        $payload = new VendorBankResource($vendorbank);

        return $this->editResponse($payload);
    }

    public function store(VendorBankRequest $request)
    {
        $vendorbank = $this->vendorbankRepository->store($request);
        $payload = new VendorBankResource($vendorbank);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $vendorbank = $this->vendorbankRepository->findByUuid($uuid);
        $payload = new VendorBankResource($vendorbank);

        return $this->showResponse($payload);
    }

    public function update(VendorBankRequest $request, $uuid)
    {
        $vendorbank = $this->vendorbankRepository->update($request, $uuid);
        $payload = new VendorBankResource($vendorbank);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->vendorbankRepository->destroy($uuid);

        $this->setMessage(__('VendorBank Delete Success...'));
        return $this->deletedResponse();
    }
}
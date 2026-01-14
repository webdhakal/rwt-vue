<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\VendorBusinessRepositoryInterface;
use Modules\Admin\Http\Requests\VendorBusinessRequest;
use Modules\Admin\Transformers\VendorBusinessCollection;
use Modules\Admin\Transformers\VendorBusinessResource;

class VendorBusinessController extends Controller
{
    public function __construct(protected VendorBusinessRepositoryInterface $vendorbusinessRepository) {}

    public function index()
    {
        $vendorBusinesses = $this->vendorbusinessRepository->all();
        $payload = new VendorBusinessCollection($vendorBusinesses);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $vendorbusiness = $this->vendorbusinessRepository->findOne($id);
        $payload = new VendorBusinessResource($vendorbusiness);

        return $this->editResponse($payload);
    }

    public function store(VendorBusinessRequest $request)
    {
        $vendorbusiness = $this->vendorbusinessRepository->store($request);
        $payload = new VendorBusinessResource($vendorbusiness);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $vendorbusiness = $this->vendorbusinessRepository->findByUuid($uuid);
        $payload = new VendorBusinessResource($vendorbusiness);

        return $this->showResponse($payload);
    }

    public function update(VendorBusinessRequest $request, $uuid)
    {
        $vendorbusiness = $this->vendorbusinessRepository->update($request, $uuid);
        $payload = new VendorBusinessResource($vendorbusiness);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->vendorbusinessRepository->destroy($uuid);

        $this->setMessage(__('VendorBusiness Delete Success...'));
        return $this->deletedResponse();
    }
}
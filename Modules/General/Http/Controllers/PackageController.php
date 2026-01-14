<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\PackageRepositoryInterface;
use Modules\General\Http\Requests\PackageRequest;
use Modules\General\Transformers\PackageCollection;
use Modules\General\Transformers\PackageResource;

class PackageController extends Controller
{
    public function __construct(protected PackageRepositoryInterface $packageRepository) {}

    public function index()
    {
        $packages = $this->packageRepository->all();
        //$payload = new PackageCollection($packages);

        $this->setView('Backend/Package/Index');
        return $this->listResponse($packages);
    }

    public function create()
    {
        $this->setView('Backend/Package/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $package = $this->packageRepository->findOne($id);
        $payload = new PackageResource($package);

        $this->setView('Backend/Package/Edit');
        return $this->editResponse($payload);
    }

    public function store(PackageRequest $request)
    {
        $package = $this->packageRepository->store($request);
        $payload = new PackageResource($package);

        $this->setRoute('admin.packages.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $package = $this->packageRepository->findByUuid($uuid);
        $payload = new PackageResource($package);

        return $this->showResponse($payload);
    }

    public function update(PackageRequest $request, $uuid)
    {
        $package = $this->packageRepository->update($request, $uuid);
        $payload = new PackageResource($package);

        $this->setRoute('admin.packages.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->packageRepository->destroy($uuid);

        $this->setMessage(__('Package Delete Success...'));
        return $this->deletedResponse();
    }
}
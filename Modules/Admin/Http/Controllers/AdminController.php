<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\AdminRepositoryInterface;
use Modules\Admin\Http\Requests\AdminRequest;
use Modules\Admin\Transformers\AdminCollection;
use Modules\Admin\Transformers\AdminResource;

class AdminController extends Controller
{
    public function __construct(protected AdminRepositoryInterface $adminRepository) {}

    public function index()
    {
        $admins = $this->adminRepository->all();
        $payload = new AdminCollection($admins);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $admin = $this->adminRepository->findOne($id);
        $payload = new AdminResource($admin);

        return $this->editResponse($payload);
    }

    public function store(AdminRequest $request)
    {
        $admin = $this->adminRepository->store($request);
        $payload = new AdminResource($admin);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $admin = $this->adminRepository->findByUuid($uuid);
        $payload = new AdminResource($admin);

        return $this->showResponse($payload);
    }

    public function update(AdminRequest $request, $uuid)
    {
        $admin = $this->adminRepository->update($request, $uuid);
        $payload = new AdminResource($admin);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->adminRepository->destroy($uuid);

        $this->setMessage(__('Admin Delete Success...'));
        return $this->deletedResponse();
    }
}
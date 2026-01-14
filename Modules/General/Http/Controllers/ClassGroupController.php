<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\ClassGroupRepositoryInterface;
use Modules\General\Http\Requests\ClassGroupRequest;
use Modules\General\Transformers\ClassGroupCollection;
use Modules\General\Transformers\ClassGroupResource;

class ClassGroupController extends Controller
{
    public function __construct(protected ClassGroupRepositoryInterface $classgroupRepository) {}

    public function index()
    {
        $classgroups = $this->classgroupRepository->all();
        //$payload = new ClassGroupCollection($classgroups);

        $this->setView('Backend/ClassGroup/Index');
        return $this->listResponse($classgroups);
    }

    public function create()
    {
        $this->setView('Backend/ClassGroup/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $classgroup = $this->classgroupRepository->findOne($id);
        $payload = new ClassGroupResource($classgroup);

        $this->setView('Backend/ClassGroup/Edit');
        return $this->editResponse($payload);
    }

    public function store(ClassGroupRequest $request)
    {
        $classgroup = $this->classgroupRepository->store($request);
        $payload = new ClassGroupResource($classgroup);

        $this->setRoute('admin.classgroups.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $classgroup = $this->classgroupRepository->findByUuid($uuid);
        $payload = new ClassGroupResource($classgroup);

        return $this->showResponse($payload);
    }

    public function update(ClassGroupRequest $request, $uuid)
    {
        $classgroup = $this->classgroupRepository->update($request, $uuid);
        $payload = new ClassGroupResource($classgroup);

        $this->setRoute('admin.classgroups.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->classgroupRepository->destroy($uuid);

        $this->setMessage(__('ClassGroup Delete Success...'));
        return $this->deletedResponse();
    }
}
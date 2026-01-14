<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\ClassTypeRepositoryInterface;
use Modules\General\Http\Requests\ClassTypeRequest;
use Modules\General\Transformers\ClassTypeCollection;
use Modules\General\Transformers\ClassTypeResource;

class ClassTypeController extends Controller
{
    public function __construct(protected ClassTypeRepositoryInterface $classtypeRepository) {}

    public function index()
    {
        $classtypes = $this->classtypeRepository->all();
        //$payload = new ClassTypeCollection($classtypes);

        $this->setView('Backend/ClassType/Index');
        return $this->listResponse($classtypes);
    }

    public function create()
    {
        $this->setView('Backend/ClassType/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $classtype = $this->classtypeRepository->findOne($id);
        $payload = new ClassTypeResource($classtype);

        $this->setView('Backend/ClassType/Edit');
        return $this->editResponse($payload);
    }

    public function store(ClassTypeRequest $request)
    {
        $classtype = $this->classtypeRepository->store($request);
        $payload = new ClassTypeResource($classtype);

        $this->setRoute('admin.classtypes.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $classtype = $this->classtypeRepository->findByUuid($uuid);
        $payload = new ClassTypeResource($classtype);

        return $this->showResponse($payload);
    }

    public function update(ClassTypeRequest $request, $uuid)
    {
        $classtype = $this->classtypeRepository->update($request, $uuid);
        $payload = new ClassTypeResource($classtype);

        $this->setRoute('admin.classtypes.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->classtypeRepository->destroy($uuid);

        $this->setMessage(__('ClassType Delete Success...'));
        return $this->deletedResponse();
    }
}
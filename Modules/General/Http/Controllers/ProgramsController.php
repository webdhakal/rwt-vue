<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\ProgramsRepositoryInterface;
use Modules\General\Http\Requests\ProgramsRequest;
use Modules\General\Transformers\ProgramsCollection;
use Modules\General\Transformers\ProgramsResource;

class ProgramsController extends Controller
{
    public function __construct(protected ProgramsRepositoryInterface $programsRepository) {}

    public function index()
    {
        $programss = $this->programsRepository->all();
        //$payload = new ProgramsCollection($programss);

        $this->setView('Backend/Programs/Index');
        return $this->listResponse($programss);
    }

    public function create()
    {
        $this->setView('Backend/Programs/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $programs = $this->programsRepository->findOne($id);
        $payload = new ProgramsResource($programs);

        $this->setView('Backend/Programs/Edit');
        return $this->editResponse($payload);
    }

    public function store(ProgramsRequest $request)
    {
        $programs = $this->programsRepository->store($request);
        $payload = new ProgramsResource($programs);

        $this->setRoute('admin.programss.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $programs = $this->programsRepository->findByUuid($uuid);
        $payload = new ProgramsResource($programs);

        return $this->showResponse($payload);
    }

    public function update(ProgramsRequest $request, $uuid)
    {
        $programs = $this->programsRepository->update($request, $uuid);
        $payload = new ProgramsResource($programs);

        $this->setRoute('admin.programss.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->programsRepository->destroy($uuid);

        $this->setMessage(__('Programs Delete Success...'));
        return $this->deletedResponse();
    }
}
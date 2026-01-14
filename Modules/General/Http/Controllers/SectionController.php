<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\SectionRepositoryInterface;
use Modules\General\Http\Requests\SectionRequest;
use Modules\General\Transformers\SectionCollection;
use Modules\General\Transformers\SectionResource;

class SectionController extends Controller
{
    public function __construct(protected SectionRepositoryInterface $sectionRepository) {}

    public function index()
    {
        $sections = $this->sectionRepository->all();
        $payload = new SectionCollection($sections);

        $this->setView('Backend/Section/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $section = $this->sectionRepository->findOne($id);
        $payload = new SectionResource($section);

        return $this->editResponse($payload);
    }

    public function store(SectionRequest $request)
    {
        $section = $this->sectionRepository->store($request);
        $payload = new SectionResource($section);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $section = $this->sectionRepository->findByUuid($uuid);
        $payload = new SectionResource($section);

        return $this->showResponse($payload);
    }

    public function update(SectionRequest $request, $uuid)
    {
        $section = $this->sectionRepository->update($request, $uuid);
        $payload = new SectionResource($section);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $section = $this->sectionRepository->destroy($uuid);

        $this->setMessage(__('Section Delete Success...'));
        return $this->deletedResponse();
    }
}

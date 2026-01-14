<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\PageSectionRepositoryInterface;
use Modules\General\Http\Requests\PageSectionRequest;
use Modules\General\Transformers\PageSectionCollection;
use Modules\General\Transformers\PageSectionResource;

class PageSectionController extends Controller
{
    public function __construct(protected PageSectionRepositoryInterface $pagesectionRepository) {}

    public function index()
    {
        $pageSections = $this->pagesectionRepository->all();
        $payload = new PageSectionCollection($pageSections);

        $this->setView('Backend/Pages/Sections');
        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $pagesection = $this->pagesectionRepository->findOne($id);
        $payload = new PageSectionResource($pagesection);

        return $this->editResponse($payload);
    }

    public function store(PageSectionRequest $request)
    {
        $pagesection = $this->pagesectionRepository->store($request);
        $payload = new PageSectionResource($pagesection);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $pagesection = $this->pagesectionRepository->findByUuid($uuid);
        $payload = new PageSectionResource($pagesection);

        return $this->showResponse($payload);
    }

    public function update(PageSectionRequest $request, $uuid)
    {
        $pagesection = $this->pagesectionRepository->update($request, $uuid);
        $payload = new PageSectionResource($pagesection);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        dd($uuid);
        $this->pagesectionRepository->destroy($uuid);

        $this->setMessage(__('PageSection Delete Success...'));
        return $this->deletedResponse();
    }
}

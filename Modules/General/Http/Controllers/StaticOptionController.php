<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\StaticOptionRepositoryInterface;
use Modules\General\Http\Requests\StaticOptionRequest;
use Modules\General\Transformers\StaticOptionCollection;
use Modules\General\Transformers\StaticOptionResource;

class StaticOptionController extends Controller
{
    public function __construct(protected StaticOptionRepositoryInterface $staticoptionRepository) {}

    public function index()
    {
        $staticoptions = $this->staticoptionRepository->all();
        $payload = new StaticOptionCollection($staticoptions);

        $this->setView('Admin/StaticOption/Index');
        $this->setMessage(__('Static options fetched successfully'));

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $staticoption = $this->staticoptionRepository->findOne($id);
        $payload = new StaticOptionResource($staticoption);

        return $this->editResponse($payload);
    }

    public function store(StaticOptionRequest $request)
    {
        $staticoption = $this->staticoptionRepository->store($request);
        $payload = new StaticOptionResource($staticoption);

        $this->setMessage(__('Static options created successfully'));
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $staticoption = $this->staticoptionRepository->findByUuid($uuid);
        $payload = new StaticOptionResource($staticoption);

        return $this->showResponse($payload);
    }

    public function update(StaticOptionRequest $request, $uuid)
    {
        $staticoption = $this->staticoptionRepository->update($request, $uuid);
        $payload = new StaticOptionResource($staticoption);

        $this->setMessage(__('Static options updated successfully'));
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->staticoptionRepository->destroy($uuid);

        $this->setMessage(__('Static options deleted successfully'));
        return $this->deletedResponse();
    }
}

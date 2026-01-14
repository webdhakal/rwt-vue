<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\StateRepositoryInterface;
use Modules\General\Http\Requests\StateRequest;
use Modules\General\Transformers\StateCollection;
use Modules\General\Transformers\StateResource;

class StateController extends Controller
{
    public function __construct(protected StateRepositoryInterface $stateRepository) {}

    public function index()
    {
        $states = $this->stateRepository->all();
        $payload = new StateCollection($states);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $state = $this->stateRepository->findOne($id);
        $payload = new StateResource($state);

        return $this->editResponse($payload);
    }

    public function store(StateRequest $request)
    {
        $state = $this->stateRepository->store($request);
        $payload = new StateResource($state);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $state = $this->stateRepository->findByUuid($uuid);
        $payload = new StateResource($state);

        return $this->showResponse($payload);
    }

    public function update(StateRequest $request, $uuid)
    {
        $state = $this->stateRepository->update($request, $uuid);
        $payload = new StateResource($state);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->stateRepository->destroy($uuid);

        $this->setMessage(__('State Delete Success...'));
        return $this->deletedResponse();
    }
}
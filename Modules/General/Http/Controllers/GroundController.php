<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\GroundRepositoryInterface;
use Modules\General\Http\Requests\GroundRequest;
use Modules\General\Transformers\GroundCollection;
use Modules\General\Transformers\GroundResource;

class GroundController extends Controller
{
    public function __construct(protected GroundRepositoryInterface $groundRepository) {}

    public function index()
    {
        $grounds = $this->groundRepository->all();
        $payload = new GroundCollection($grounds);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $ground = $this->groundRepository->findOne($id);
        $payload = new GroundResource($ground);

        return $this->editResponse($payload);
    }

    public function store(GroundRequest $request)
    {
        $ground = $this->groundRepository->store($request);
        $payload = new GroundResource($ground);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $ground = $this->groundRepository->findByUuid($uuid);
        $payload = new GroundResource($ground);

        return $this->showResponse($payload);
    }

    public function update(GroundRequest $request, $uuid)
    {
        $ground = $this->groundRepository->update($request, $uuid);
        $payload = new GroundResource($ground);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->groundRepository->destroy($uuid);

        $this->setMessage(__('Ground Delete Success...'));
        return $this->deletedResponse();
    }
}

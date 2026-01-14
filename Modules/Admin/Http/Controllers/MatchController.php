<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\MatchRepositoryInterface;
use Modules\Admin\Http\Requests\MatchRequest;
use Modules\Admin\Transformers\MatchCollection;
use Modules\Admin\Transformers\MatchResource;

class MatchController extends Controller
{
    public function __construct(protected MatchRepositoryInterface $matchRepository) {}

    public function index()
    {
        $matchs = $this->matchRepository->all();
        $payload = new MatchCollection($matchs);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $match = $this->matchRepository->findOne($id);
        $payload = new MatchResource($match);

        return $this->editResponse($payload);
    }

    public function store(MatchRequest $request)
    {
        $match = $this->matchRepository->store($request);
        $payload = new MatchResource($match);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $match = $this->matchRepository->findByUuid($uuid);
        $payload = new MatchResource($match);

        return $this->showResponse($payload);
    }

    public function update(MatchRequest $request, $uuid)
    {
        $match = $this->matchRepository->update($request, $uuid);
        $payload = new MatchResource($match);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->matchRepository->destroy($uuid);

        $this->setMessage(__('Match Delete Success...'));
        return $this->deletedResponse();
    }
}
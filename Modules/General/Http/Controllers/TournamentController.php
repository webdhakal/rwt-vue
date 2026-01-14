<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\TournamentRepositoryInterface;
use Modules\General\Http\Requests\TournamentRequest;
use Modules\General\Transformers\TournamentCollection;
use Modules\General\Transformers\TournamentResource;

class TournamentController extends Controller
{
    public function __construct(protected TournamentRepositoryInterface $tournamentRepository) {}

    public function index()
    {
        $tournaments = $this->tournamentRepository->all();
        $payload = new TournamentCollection($tournaments);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $tournament = $this->tournamentRepository->findOne($id);
        $payload = new TournamentResource($tournament);

        return $this->editResponse($payload);
    }

    public function store(TournamentRequest $request)
    {
        $tournament = $this->tournamentRepository->store($request);
        $payload = new TournamentResource($tournament);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $tournament = $this->tournamentRepository->findByUuid($uuid);
        $payload = new TournamentResource($tournament);

        return $this->showResponse($payload);
    }

    public function update(TournamentRequest $request, $uuid)
    {
        $tournament = $this->tournamentRepository->update($request, $uuid);
        $payload = new TournamentResource($tournament);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->tournamentRepository->destroy($uuid);

        $this->setMessage(__('Tournament Delete Success...'));
        return $this->deletedResponse();
    }
}

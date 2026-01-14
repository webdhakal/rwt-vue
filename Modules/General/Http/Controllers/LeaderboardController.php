<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\LeaderboardRepositoryInterface;
use Modules\General\Http\Requests\LeaderboardRequest;
use Modules\General\Transformers\LeaderboardCollection;
use Modules\General\Transformers\LeaderboardResource;

class LeaderboardController extends Controller
{
    public function __construct(protected LeaderboardRepositoryInterface $leaderboardRepository) {}

    public function index()
    {
        $leaderboards = $this->leaderboardRepository->all();
        //$payload = new LeaderboardCollection($leaderboards);

        $this->setView('Backend/Leaderboard/Index');
        return $this->listResponse($leaderboards);
    }

    public function create()
    {
        $this->setView('Backend/Leaderboard/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $leaderboard = $this->leaderboardRepository->findOne($id);
        $payload = new LeaderboardResource($leaderboard);

        $this->setView('Backend/Leaderboard/Edit');
        return $this->editResponse($payload);
    }

    public function store(LeaderboardRequest $request)
    {
        $leaderboard = $this->leaderboardRepository->store($request);
        $payload = new LeaderboardResource($leaderboard);

        $this->setRoute('admin.leaderboards.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $leaderboard = $this->leaderboardRepository->findByUuid($uuid);
        $payload = new LeaderboardResource($leaderboard);

        return $this->showResponse($payload);
    }

    public function update(LeaderboardRequest $request, $uuid)
    {
        $leaderboard = $this->leaderboardRepository->update($request, $uuid);
        $payload = new LeaderboardResource($leaderboard);

        $this->setRoute('admin.leaderboards.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->leaderboardRepository->destroy($uuid);

        $this->setMessage(__('Leaderboard Delete Success...'));
        return $this->deletedResponse();
    }
}
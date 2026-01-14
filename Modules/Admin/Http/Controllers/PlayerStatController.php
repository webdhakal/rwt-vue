<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\PlayerStatRepositoryInterface;
use Modules\Admin\Http\Requests\PlayerStatRequest;
use Modules\Admin\Transformers\PlayerStatCollection;
use Modules\Admin\Transformers\PlayerStatResource;

class PlayerStatController extends Controller
{
    public function __construct(protected PlayerStatRepositoryInterface $playerstatRepository) {}

    public function index()
    {
        $playerstats = $this->playerstatRepository->all();
        $payload = new PlayerStatCollection($playerstats);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $playerstat = $this->playerstatRepository->findOne($id);
        $payload = new PlayerStatResource($playerstat);

        return $this->editResponse($payload);
    }

    public function store(PlayerStatRequest $request)
    {
        $playerstat = $this->playerstatRepository->store($request);
        $payload = new PlayerStatResource($playerstat);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $playerstat = $this->playerstatRepository->findByUuid($uuid);
        $payload = new PlayerStatResource($playerstat);

        return $this->showResponse($payload);
    }

    public function update(PlayerStatRequest $request, $uuid)
    {
        $playerstat = $this->playerstatRepository->update($request, $uuid);
        $payload = new PlayerStatResource($playerstat);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->playerstatRepository->destroy($uuid);

        $this->setMessage(__('PlayerStat Delete Success...'));
        return $this->deletedResponse();
    }
}
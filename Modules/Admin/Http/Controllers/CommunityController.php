<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\CommunityRepositoryInterface;
use Modules\Admin\Http\Requests\CommunityRequest;
use Modules\Admin\Transformers\CommunityCollection;
use Modules\Admin\Transformers\CommunityResource;

class CommunityController extends Controller
{
    public function __construct(protected CommunityRepositoryInterface $communityRepository) {}

    public function index()
    {
        // $communitys = $this->communityRepository->all();
        // $payload = new CommunityCollection($communitys);

        $this->setView('admin/community');
        return $this->listResponse();
    }

    public function store(CommunityRequest $request)
    {
        $community = $this->communityRepository->store($request);
        $payload = new CommunityResource($community);

        $this->setView('admin/community');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $community = $this->communityRepository->findByUuid($uuid);
        $payload = new CommunityResource($community);

        return $this->showResponse($payload);
    }

    public function update(CommunityRequest $request, $uuid)
    {
        $community = $this->communityRepository->update($request, $uuid);
        $payload = new CommunityResource($community);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->communityRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }

    // public function restore($uuid)
    // {
    //     if ($this->communityRepository->restoreByUuid($uuid)) {
    //         return $this->restoredResponse($uuid);
    //     }

    //     return $this->notFoundResponse($uuid);
    // }

    // public function forceDelete($uuid)
    // {
    //     if ($this->communityRepository->forceDeleteByUuid($uuid)) {
    //         return $this->forceDeletedResponse($uuid);
    //     }

    //     return $this->notFoundResponse($uuid);
    // }
}

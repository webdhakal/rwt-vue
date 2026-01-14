<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\ActivityRepositoryInterface;
use Modules\Admin\Http\Requests\ActivityRequest;
use Modules\Admin\Transformers\ActivityCollection;
use Modules\Admin\Transformers\ActivityResource;

class ActivityController extends Controller
{
    public function __construct(protected ActivityRepositoryInterface $activityRepository) {}

    public function index()
    {
        $activitys = $this->activityRepository->all();
        $payload = new ActivityCollection($activitys);

        $this->setView('admin/activity/index');
        return $this->listResponse($payload);
    }

    public function store(ActivityRequest $request)
    {
        $activity = $this->activityRepository->store($request);
        $payload = new ActivityResource($activity);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $activity = $this->activityRepository->findByUuid($uuid);
        $payload = new ActivityResource($activity);

        return $this->showResponse($payload);
    }

    public function update(ActivityRequest $request, $uuid)
    {
        $activity = $this->activityRepository->update($request, $uuid);
        $payload = new ActivityResource($activity);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->activityRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }

    public function restore($uuid)
    {
        if ($this->activityRepository->restoreByUuid($uuid)) {
            return $this->restoredResponse($uuid);
        }

        return $this->notFoundResponse($uuid);
    }

    public function forceDelete($uuid)
    {
        if ($this->activityRepository->forceDeleteByUuid($uuid)) {
            return $this->forceDeletedResponse($uuid);
        }

        return $this->notFoundResponse($uuid);
    }
}

<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;
use App\Enums\WorkoutLevelEnum;

use Modules\Admin\Interfaces\WorkoutRepositoryInterface;
use Modules\Admin\Http\Requests\WorkoutRequest;
use Modules\Admin\Transformers\WorkoutCollection;
use Modules\Admin\Transformers\WorkoutResource;
use Modules\Ecommerce\Interfaces\CategoryRepositoryInterface;
use Illuminate\Support\Str;

class WorkoutController extends Controller
{
    public function __construct(
        protected WorkoutRepositoryInterface $workoutRepository,
        protected CategoryRepositoryInterface $categoryRepository
    ) {}

    public function index()
    {
        $workouts = $this->workoutRepository->all();
        //$payload = new WorkoutCollection($workouts);
        $categories = $this->categoryRepository->getWorkoutCategory();

        $levels = collect(WorkoutLevelEnum::cases())
            ->mapWithKeys(fn($role) => [
                $role->value => Str::of($role->name)->replace('_', ' ')->title()->toString()
            ])
            ->toArray();

        $this->setView('admin/workout/index');
        return $this->listResponse($workouts, compact('categories', 'levels'));
    }

    public function create()
    {
        $this->setView('Backend/Workout/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $workout = $this->workoutRepository->findOne($id);
        $payload = new WorkoutResource($workout);

        $this->setView('Backend/Workout/Edit');
        return $this->editResponse($payload);
    }

    public function store(WorkoutRequest $request)
    {
        $workout = $this->workoutRepository->store($request);
        $payload = new WorkoutResource($workout);

        $this->setRoute('admin.workouts.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $workout = $this->workoutRepository->findByUuid($uuid);
        $payload = new WorkoutResource($workout);

        return $this->showResponse($payload);
    }

    public function update(WorkoutRequest $request, $uuid)
    {
        $workout = $this->workoutRepository->update($request, $uuid);
        $payload = new WorkoutResource($workout);

        $this->setRoute('admin.workouts.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->workoutRepository->destroy($uuid);

        $this->setMessage(__('Workout Delete Success...'));
        return $this->deletedResponse();
    }
}

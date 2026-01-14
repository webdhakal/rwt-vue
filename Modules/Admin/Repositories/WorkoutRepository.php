<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\WorkoutRepositoryInterface;
use Modules\Admin\Entities\Workout;
use App\Base\BaseRepository;

class WorkoutRepository extends BaseRepository implements WorkoutRepositoryInterface
{
    public function __construct(Workout $model)
    {
        parent::__construct($model);
    }
}

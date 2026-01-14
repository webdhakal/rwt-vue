<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\ActivityRepositoryInterface;
use Modules\Admin\Entities\Activity;
use App\Base\BaseRepository;

class ActivityRepository extends BaseRepository implements ActivityRepositoryInterface
{
    public function __construct(Activity $model)
    {
        parent::__construct($model);
    }
}

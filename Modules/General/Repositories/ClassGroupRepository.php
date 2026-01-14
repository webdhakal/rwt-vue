<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\ClassGroupRepositoryInterface;
use Modules\General\Entities\ClassGroup;
use App\Base\BaseRepository;

class ClassGroupRepository extends BaseRepository implements ClassGroupRepositoryInterface
{
    public function __construct(ClassGroup $model)
    {
        parent::__construct($model);
    }
}

<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\ClassTypeRepositoryInterface;
use Modules\General\Entities\ClassType;
use App\Base\BaseRepository;

class ClassTypeRepository extends BaseRepository implements ClassTypeRepositoryInterface
{
    public function __construct(ClassType $model)
    {
        parent::__construct($model);
    }
}

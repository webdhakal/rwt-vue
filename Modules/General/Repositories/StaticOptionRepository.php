<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\StaticOptionRepositoryInterface;
use Modules\General\Entities\StaticOption;
use App\Base\BaseRepository;

class StaticOptionRepository extends BaseRepository implements StaticOptionRepositoryInterface
{
    public function __construct(StaticOption $model)
    {
        parent::__construct($model);
    }
}

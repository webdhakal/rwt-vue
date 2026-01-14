<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\StateRepositoryInterface;
use Modules\General\Entities\State;
use App\Base\BaseRepository;

class StateRepository extends BaseRepository implements StateRepositoryInterface
{
    public function __construct(State $model)
    {
        parent::__construct($model);
    }
}

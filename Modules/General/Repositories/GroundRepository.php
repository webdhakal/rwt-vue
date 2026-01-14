<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\GroundRepositoryInterface;
use Modules\General\Entities\Ground;
use App\Base\BaseRepository;

class GroundRepository extends BaseRepository implements GroundRepositoryInterface
{
    public function __construct(Ground $model)
    {
        parent::__construct($model);
    }
}

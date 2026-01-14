<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\UnitRepositoryInterface;
use Modules\Ecommerce\Entities\Unit;
use App\Base\BaseRepository;

class UnitRepository extends BaseRepository implements UnitRepositoryInterface
{
    public function __construct(Unit $model)
    {
        parent::__construct($model);
    }
}

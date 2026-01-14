<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\VehicleTypeRepositoryInterface;
use Modules\Ecommerce\Entities\VehicleType;
use App\Base\BaseRepository;

class VehicleTypeRepository extends BaseRepository implements VehicleTypeRepositoryInterface
{
    public function __construct(VehicleType $model)
    {
        parent::__construct($model);
    }
}

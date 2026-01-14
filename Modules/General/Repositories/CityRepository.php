<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CityRepositoryInterface;
use Modules\General\Entities\City;
use App\Base\BaseRepository;

class CityRepository extends BaseRepository implements CityRepositoryInterface
{
    public function __construct(City $model)
    {
        parent::__construct($model);
    }
}

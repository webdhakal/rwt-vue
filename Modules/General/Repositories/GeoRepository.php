<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\GeoRepositoryInterface;
use Modules\General\Entities\Geo;
use App\Base\BaseRepository;

class GeoRepository extends BaseRepository implements GeoRepositoryInterface
{
    public function __construct(Geo $model)
    {
        parent::__construct($model);
    }
}

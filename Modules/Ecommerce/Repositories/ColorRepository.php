<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ColorRepositoryInterface;
use Modules\Ecommerce\Entities\Color;
use App\Base\BaseRepository;

class ColorRepository extends BaseRepository implements ColorRepositoryInterface
{
    public function __construct(Color $model)
    {
        parent::__construct($model);
    }
}

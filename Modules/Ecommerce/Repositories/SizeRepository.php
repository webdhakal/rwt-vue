<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\SizeRepositoryInterface;
use Modules\Ecommerce\Entities\Size;
use App\Base\BaseRepository;

class SizeRepository extends BaseRepository implements SizeRepositoryInterface
{
    public function __construct(Size $model)
    {
        parent::__construct($model);
    }
}

<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProductUomRepositoryInterface;
use Modules\Ecommerce\Entities\ProductUom;
use App\Base\BaseRepository;

class ProductUomRepository extends BaseRepository implements ProductUomRepositoryInterface
{
    public function __construct(ProductUom $model)
    {
        parent::__construct($model);
    }
}

<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProductAttributeRepositoryInterface;
use Modules\Ecommerce\Entities\ProductAttribute;
use App\Base\BaseRepository;

class ProductAttributeRepository extends BaseRepository implements ProductAttributeRepositoryInterface
{
    public function __construct(ProductAttribute $model)
    {
        parent::__construct($model);
    }
}

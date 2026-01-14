<?php

namespace Modules\Ecommerce\Interfaces;

use App\Base\BaseRepositoryInterface;

interface BrandRepositoryInterface extends BaseRepositoryInterface
{
    public function getBrands();
}

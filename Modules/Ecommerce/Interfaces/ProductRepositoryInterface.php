<?php

namespace Modules\Ecommerce\Interfaces;

use App\Base\BaseRepositoryInterface;

interface ProductRepositoryInterface extends BaseRepositoryInterface
{
    public function findByCode(string $code);
    public function getSidebarHavingProducts();
}

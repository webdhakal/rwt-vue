<?php

namespace Modules\Ecommerce\Interfaces;

use App\Base\BaseRepositoryInterface;

interface InventoryRepositoryInterface extends BaseRepositoryInterface
{
    public function getOverview();
}

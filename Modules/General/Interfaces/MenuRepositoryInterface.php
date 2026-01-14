<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface MenuRepositoryInterface extends BaseRepositoryInterface
{
    public function getMenus();
}

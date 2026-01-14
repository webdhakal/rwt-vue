<?php

namespace Modules\Ecommerce\Interfaces;

use App\Base\BaseRepositoryInterface;

interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    public function findByOrderCode($orderCode);
    public function findByUserEmail($email);
}

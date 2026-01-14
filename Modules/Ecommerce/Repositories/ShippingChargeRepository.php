<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ShippingChargeRepositoryInterface;
use Modules\Ecommerce\Entities\ShippingCharge;
use App\Base\BaseRepository;

class ShippingChargeRepository extends BaseRepository implements ShippingChargeRepositoryInterface
{
    public function __construct(ShippingCharge $model)
    {
        parent::__construct($model);
    }
}

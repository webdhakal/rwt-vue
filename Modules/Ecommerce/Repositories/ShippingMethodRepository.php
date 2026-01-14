<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ShippingMethodRepositoryInterface;
use Modules\Ecommerce\Entities\ShippingMethod;
use App\Base\BaseRepository;

class ShippingMethodRepository extends BaseRepository implements ShippingMethodRepositoryInterface
{
    public function __construct(ShippingMethod $model)
    {
        parent::__construct($model);
    }
}

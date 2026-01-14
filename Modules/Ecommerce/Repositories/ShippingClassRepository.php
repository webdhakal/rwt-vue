<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ShippingClassRepositoryInterface;
use Modules\Ecommerce\Entities\ShippingClass;
use App\Base\BaseRepository;

class ShippingClassRepository extends BaseRepository implements ShippingClassRepositoryInterface
{
    public function __construct(ShippingClass $model)
    {
        parent::__construct($model);
    }
}

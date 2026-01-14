<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\DeliveryManRepositoryInterface;
use Modules\Ecommerce\Entities\DeliveryMan;
use App\Base\BaseRepository;

class DeliveryManRepository extends BaseRepository implements DeliveryManRepositoryInterface
{
    public function __construct(DeliveryMan $model)
    {
        parent::__construct($model);
    }
}

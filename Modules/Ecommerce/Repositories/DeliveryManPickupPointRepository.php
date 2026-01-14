<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\DeliveryManPickupPointRepositoryInterface;
use Modules\Ecommerce\Entities\DeliveryManPickupPoint;
use App\Base\BaseRepository;

class DeliveryManPickupPointRepository extends BaseRepository implements DeliveryManPickupPointRepositoryInterface
{
    public function __construct(DeliveryManPickupPoint $model)
    {
        parent::__construct($model);
    }
}

<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\DeliveryOptionRepositoryInterface;
use Modules\Ecommerce\Entities\DeliveryOption;
use App\Base\BaseRepository;

class DeliveryOptionRepository extends BaseRepository implements DeliveryOptionRepositoryInterface
{
    public function __construct(DeliveryOption $model)
    {
        parent::__construct($model);
    }
}

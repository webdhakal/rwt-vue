<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProductRefundRepositoryInterface;
use Modules\Ecommerce\Entities\ProductRefund;
use App\Base\BaseRepository;

class ProductRefundRepository extends BaseRepository implements ProductRefundRepositoryInterface
{
    public function __construct(ProductRefund $model)
    {
        parent::__construct($model);
    }
}

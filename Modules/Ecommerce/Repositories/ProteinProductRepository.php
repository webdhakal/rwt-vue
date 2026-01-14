<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProteinProductRepositoryInterface;
use Modules\Ecommerce\Entities\ProteinProduct;
use App\Base\BaseRepository;

class ProteinProductRepository extends BaseRepository implements ProteinProductRepositoryInterface
{
    public function __construct(ProteinProduct $model)
    {
        parent::__construct($model);
    }
}

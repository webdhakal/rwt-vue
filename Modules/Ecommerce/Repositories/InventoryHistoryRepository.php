<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\InventoryHistoryRepositoryInterface;
use Modules\Ecommerce\Entities\InventoryHistory;
use App\Base\BaseRepository;

class InventoryHistoryRepository extends BaseRepository implements InventoryHistoryRepositoryInterface
{
    public function __construct(InventoryHistory $model)
    {
        parent::__construct($model);
    }
}

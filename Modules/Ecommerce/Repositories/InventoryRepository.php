<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\InventoryRepositoryInterface;
use Modules\Ecommerce\Entities\Inventory;
use App\Base\BaseRepository;

class InventoryRepository extends BaseRepository implements InventoryRepositoryInterface
{
    public function __construct(Inventory $model)
    {
        parent::__construct($model);
    }

    public function getOverview()
    {
        $totals = $this->model->selectRaw('SUM(sold_count) as total_sold_count, COUNT(product_id) as total_product_count')
            ->first();

        $totalSoldCount    = (int) $totals->total_sold_count;
        $totalProductCount = (int) $totals->total_product_count;

        return [
            'total_sold_count' => $totalSoldCount,
            'total_product_count' => $totalProductCount,
        ];
    }
}

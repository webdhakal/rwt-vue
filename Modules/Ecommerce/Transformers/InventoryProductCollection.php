<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;
use App\Services\QueryService;

class InventoryProductCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';

    protected function wrapCollection(): array
    {
        return [
            'overview' => $this->getOverview(),
            $this->wrapKey => $this->collection
        ];
    }

    public function getOverview()
    {
        return QueryService::getInventoryOverview();
    }
}

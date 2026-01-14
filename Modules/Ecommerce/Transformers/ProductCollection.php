<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;
use App\Services\QueryService;

class ProductCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';

    protected function wrapCollection(): array
    {
        return [
            // ...$this->mergeOverview(),
            $this->wrapKey => $this->collection
        ];
    }

    public function mergeOverview()
    {
        if (!request()->routeIs(['api.admin.products.index'])) {
            return [];
        }

        return [
            'overview' => QueryService::productsOverview(),
        ];
    }
}

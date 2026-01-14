<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;
use App\Services\QueryService;

class VendorCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';

    protected function wrapCollection(): array
    {
        return [
            'overview'     => QueryService::vendorOverview(),
            $this->wrapKey => $this->collection
        ];
    }
}

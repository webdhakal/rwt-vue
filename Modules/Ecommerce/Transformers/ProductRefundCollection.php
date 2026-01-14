<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class ProductRefundCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

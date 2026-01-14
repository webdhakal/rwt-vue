<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class CurrencyRateCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

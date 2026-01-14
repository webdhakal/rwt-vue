<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class LoyaltyTransactionCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

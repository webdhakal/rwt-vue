<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class CouponCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class WishlistCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

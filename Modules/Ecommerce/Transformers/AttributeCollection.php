<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class AttributeCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

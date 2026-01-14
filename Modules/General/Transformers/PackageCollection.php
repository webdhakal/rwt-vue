<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class PackageCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class CompanyCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

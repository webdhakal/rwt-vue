<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class BranchCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

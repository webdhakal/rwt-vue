<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class ForumCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

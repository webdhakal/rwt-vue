<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class InviteCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

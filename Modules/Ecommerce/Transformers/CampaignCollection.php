<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class CampaignCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';
}

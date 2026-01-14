<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseResourceCollection as ResourceCollection;

class OverviewCollection extends ResourceCollection
{
    protected string $wrapKey = 'data';

    public function toArray(Request $request): array
    {
        return [
            'team_performance'   => $this->collection,
            'player_performance' => $this->collection,
        ];
    }
}

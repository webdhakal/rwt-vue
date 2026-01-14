<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class CurrencyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'            => $this->uuid,
            'name'          => $this->name,
            'code'          => $this->code,
            'symbol'        => $this->symbol,
            'status'        => $this->status
        ];
    }
}

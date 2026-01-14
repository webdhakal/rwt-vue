<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// use App\Base\BaseJsonResource as JsonResource;

class MetaFieldResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request)
    {
        return [
            'refund_reasons'     => $this->refund_reasons,
            'tags'               => $this->tags,
            'enums'              => $this->enums,
            'countries'          => $this->countries,
            'states'             => $this->states,
            'cities'             => $this->cities,
        ];
    }
}

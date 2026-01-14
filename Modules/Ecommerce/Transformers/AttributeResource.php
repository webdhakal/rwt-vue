<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Support\Arr;

class AttributeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'values'           => $this->values,
            'active'           => $this->active,
            'attribute_values' => AttributeValueResource::collection($this->attribute_values)
        ];
    }
}

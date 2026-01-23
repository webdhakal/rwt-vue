<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Support\Str;

class OrderProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'      => $this->uuid,
            'name'    => $this->name,
            'sku'     => $this->sku,
            'slug'    => $this->slug,
            'code'    => $this->code,
            "variant" => [
                'id'         => $this->variant?->uuid,
                'name'       => $this->variant?->name,
                'price'      => $this->variant?->price,
                'base_price' => $this->variant?->base_price,
            ]
        ];
    }
}

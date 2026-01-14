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
            'name'    => Str::join([$this->name, $this->variant?->name], ' - '),
            'sku'     => $this->sku,
            'code'    => $this->code,
            "variant" => [
                'id'         => $this->variant?->uuid,
                'attributes' => $this->variant?->attributes,
                'stock'      => $this->variant?->stock,
                'price'      => $this->variant?->price,
                'base_price' => $this->variant?->base_price,
            ]
        ];
    }
}

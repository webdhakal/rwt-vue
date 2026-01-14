<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ProductVariantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'             => $this->uuid,
            "name"           => $this->name,
            "price"          => $this->price,
            "attributes"     => $this->attributes,
            "base_price"     => $this->base_price,
            'previous_price' => $this->previous_price ?? null,
            'unit_weight'    => $this->unit_weight,
            'cost_price'     => $this->cost_price ?? null,
            'cost_per_item'  => $this->cost_per_item ?? null,
            "attributes"     => $this->variant_attributes,
            "status"         => $this->status,
            "sku_suffix"     => $this->sku_suffix,
            "stock"          => $this->stock,
            "is_backorder"   => $this->is_backorder,
        ];
    }
}

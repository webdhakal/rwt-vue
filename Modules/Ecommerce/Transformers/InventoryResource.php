<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class InventoryResource extends JsonResource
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
            'stock'   => $this->stock_count,
            'sold'    => $this->sold_count ?? 0,
            'variant' => ProductVariantResource::make($this->productVariant),
        ];
    }
}

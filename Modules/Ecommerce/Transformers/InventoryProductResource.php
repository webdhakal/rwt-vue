<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;
use Modules\Admin\Transformers\VendorResource;
use Modules\Ecommerce\Transformers\ProductVariantResource;
use Modules\General\Transformers\SpatieMediaResource;

class InventoryProductResource extends JsonResource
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
            'name'           => $this->name,
            'slug'           => $this->slug,
            'sku'            => $this->sku,
            'stock_count'    => $this->total_stock,
            'sold_count'     => $this->total_sold,
            'price'          => $this->price,
            'base_price'     => $this->base_price,
            'featured_image' => SpatieMediaResource::make($this->getFirstMedia('files')),

            // When has_variant = true → return variants    
            $this->mergeWhen($this->has_variant, [
                'price_range'        => $this->price_range,
                'base_price'         => $this->variants->min('base_price'),
                'variant_count'      => $this->variants->count(),
            ]),

            'inventories' => InventoryResource::collection($this->inventories)
        ];
    }
}

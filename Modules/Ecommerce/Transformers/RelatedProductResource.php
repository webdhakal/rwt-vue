<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\VendorResource;
use Modules\Ecommerce\Transformers\ProductVariantResource;
use Modules\General\Transformers\SpatieMediaResource;

class RelatedProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'                => $this->uuid,
            'action_id'         => $this->when(!$this->has_variant, $this->variants->value('uuid')),
            'name'              => $this->name,
            'slug'              => $this->slug,
            'sku'               => $this->sku,
            'brand'             => BrandResource::make($this->whenLoaded('brand')),
            'badge'             => BadgeResource::make($this->whenLoaded('badge')),
            'tags'              => TagResource::collection($this->whenLoaded('tags')),
            'units'             => UnitResource::collection($this->whenLoaded('units')),
            'categories'        => CategoryResource::collection($this->whenLoaded('categories')),
            'code'              => $this->code,
            'status'            => $this->status,
            'short_description' => $this->short_description,
            'vendor'            => $this->when($this->vendor_id, VendorResource::make($this->vendor)),
            'features'          => $this->features,
            'stock'             => $this->stock,
            'stock_status'      => $this->stock_status,
            'base_price'        => $this->base_price,
            'price'             => $this->price,
            'in_wishlist'       => $this->in_wishlist,
            'colors'            => $this->colorCodes,
            'sizes'             => $this->sizeCodes,
            'rating'            => $this->reviews->avg('rating'),
            'reviews_count'     => $this->reviews->count(),
            'variant_count'     => $this->when($this->has_variant, $this->variants->count())
        ];
    }
}

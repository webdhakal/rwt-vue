<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;
use Modules\Admin\Transformers\VendorResource;
use Modules\Ecommerce\Transformers\ProductVariantResource;
use Modules\General\Transformers\SpatieMediaResource;

class ProductResource extends JsonResource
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
            'name'              => $this->name,
            'slug'              => $this->slug,
            'sku'               => $this->sku,
            'brand'             => BrandResource::make($this->whenLoaded('brand')),
            'badge'             => BadgeResource::make($this->whenLoaded('badge')),
            'tags'              => TagResource::collection($this->whenLoaded('tags')),
            // 'units'             => UnitResource::collection($this->whenLoaded('units')),
            'categories'        => CategoryResource::collection($this->whenLoaded('categories')),
            // 'categories'        => CategoryResource::collection($this->categories),
            'code'              => $this->code,
            'status'            => $this->status,
            'summary'           => $this->summary,
            'short_description' => $this->short_description,
            'description'       => $this->description,
            'specifications'    => $this->specifications,
            'vendor'            => VendorResource::make($this->whenLoaded('vendor')),
            'features'          => $this->features,
            'stock_status'      => $this->stock_status,
            'stock'             => $this->stock,
            'price'             => $this->price,
            'base_price'        => $this->base_price,
            'in_wishlist'       => $this->in_wishlist,
            'is_published'      => $this->is_published,
            'is_featured'       => $this->is_featured,
            'reviews'           => ReviewResource::collection($this->whenLoaded('reviews')),
            'rating'            => $this->avg_rating,
            'reviews_count'     => $this->reviews->count(),
            'has_variant'       => $this->has_variant,
            'attributes'        => $this->attributes,
            'featured_image'    => SpatieMediaResource::make($this->getFirstMedia('files')),

            // When has_variant = true → return variants    
            $this->mergeWhen($this->has_variant, [
                'price_range'        => $this->price_range,
                'base_price'         => $this->variants->min('base_price'),
                'variant_count'      => $this->variants->count(),
                'variants'           => ProductVariantResource::collection($this->variants),
            ]),

            // When has_variant = false → merge the first (or only) variant fields into product
            $this->mergeWhen(
                !$this->has_variant,
                [
                    'unit_weight'    => $this->variants->first()?->unit_weight,
                    'previous_price' => $this->variants->first()?->previous_price,
                    'cost_price'     => $this->variants->first()?->cost_price,
                    'cost_per_item'  => $this->variants->first()?->cost_per_item,
                    'is_backorder'   => $this->variants->first()?->is_backorder,
                    'action_id'      => $this->variants->first()?->uuid,
                ]
            ),

            // 'shippings'         => $this->when($this->shippings, ShippingClassResource::collection($this->shippings)),
            // 'shipping_methods'  => $this->when($this->shippings, $this->shipping_methods),
            'related_products'  => $this->when($this->relatedProducts, RelatedProductResource::collection($this->relatedProducts))
        ];
    }
}

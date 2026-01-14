<?php

namespace Modules\Ecommerce\Transformers\Admin;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;
use Modules\Ecommerce\Transformers\BrandResource;
use Modules\Ecommerce\Transformers\CategoryResource;
use Modules\Ecommerce\Transformers\ProductVariantResource;
use Modules\Ecommerce\Transformers\ReviewResource;
use Modules\Ecommerce\Transformers\TagResource;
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
            'id'             => $this->uuid,
            'action_id'      => $this->when(!$this->has_variant, $this->variants->value('uuid')),
            'name'           => $this->name,
            'slug'           => $this->slug,
            'brand'          => BrandResource::make($this->whenLoaded('brand')),
            'tags'           => TagResource::collection($this->whenLoaded('tags')),
            'categories'     => CategoryResource::collection($this->whenLoaded('categories')),
            'code'           => $this->code,
            'badges'         => $this->badges,
            'status'         => $this->status ? 'active' : 'inactive',
            'summary'        => $this->summary,
            'description'    => $this->description,
            'specifications' => $this->specifications,
            'features'       => $this->features,
            'price'          => $this->price,
            'base_price'     => $this->base_price,
            'stock'          => $this->stock,
            'vendor'         => $this->when($this->user_id, UserResource::make($this->vendor)),
            'in_wishlist'    => $this->in_wishlist,
            'colors'         => $this->colorCodes,
            'sizes'          => $this->sizeCodes,
            'reviews'        => ReviewResource::collection($this->whenLoaded('reviews')),
            'rating'         => $this->reviews->avg('rating'),
            'has_variant'    => (bool) $this->has_variant,
            'variants'       => ProductVariantResource::collection($this->variants),
            // 'files'          => SpatieMediaResource::collection($this->getMedia('files'))
        ];
    }
}

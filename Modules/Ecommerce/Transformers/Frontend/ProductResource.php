<?php

namespace Modules\Ecommerce\Transformers\Frontend;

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
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->uuid,
            'name'       => $this->name,
            'slug'       => $this->slug,
            'sku'        => $this->sku,
            'price'      => $this->price,
            'image'      => $this->getFirstMediaUrl('files') ?? getRandomImage($this->id),
            'base_price' => $this->base_price
        ];
    }
}

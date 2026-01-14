<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;
use Modules\Admin\Transformers\VendorResource;
use Modules\Ecommerce\Transformers\ProductVariantResource;
use Modules\General\Transformers\SpatieMediaResource;

class CartProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            "id"      => $this->uuid,
            "name"    => $this->name,
            'sku'     => $this->sku,
            'slug'    => $this->slug,
            'code'    => $this->code,
            "variant" => [
                'id'         => $this->variant?->uuid,
                'attributes' => $this->variant?->variant_attributes,
                'stock'      => $this->variant?->stock,
                'price'      => $this->variant?->price,
                'base_price' => $this->variant?->base_price,
            ]
        ];
    }
}

<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
// use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->product && $this->variant) {
            $this->product->setRelation('variant', $this->variant);
        }

        return [
            'id'        => $this->uuid,
            'for_later' => $this->for_later,
            'vendor'    => $this->when($this->product?->vendor, $this->product?->vendor?->name),
            'quantity'  => $this->quantity,
            'price'     => $this->price,
            'total'     => $this->total_price,
            'product'   => CartProductResource::make($this->product),
        ];
    }
}

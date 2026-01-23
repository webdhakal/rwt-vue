<?php

namespace Modules\Ecommerce\Transformers;

use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Http\Request;

class CartResource extends JsonResource
{
    public function appendedResource(Request $request): array
    {
        return [
            'id'          => $this->uuid,
            'cart_count'  => (int) $this->cart_count,
            'grand_total' => $this->total,
            'items'       => CartItemResource::collection($this->whenLoaded('items')),
        ];
    }
}

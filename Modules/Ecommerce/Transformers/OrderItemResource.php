<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function appendedResource(Request $request): array
    {
        if ($this->variant && $this->product) {
            $this->product->setRelation('variant', $this->variant);
        }

        return [
            'id'            => $this->uuid,
            'product'       => OrderProductResource::make($this->product),
            'quantity'      => $this->quantity,
            'unit_amount'   => $this->unit_amount,
            'total_amount'  => $this->total_amount,
            'has_reviewed'  => $this->has_reviewed, // get from OrderItem model
        ];
    }
}

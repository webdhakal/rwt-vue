<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ShippingClassResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'         => $this->uuid,
            'name'       => $this->name,
            'is_default' => $this->is_default,
            'status'     => $this->status,
            'charges'    => $this->when($this->charges, ShippingChargeResource::collection($this->charges), [])
        ];
    }
}

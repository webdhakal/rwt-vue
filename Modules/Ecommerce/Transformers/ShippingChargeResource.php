<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\General\Transformers\CityResource;
use Modules\General\Transformers\StateResource;

class ShippingChargeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'            => $this->uuid,
            'city'          => $this->city_name,
            'state'         => $this->when($this->state, StateResource::make($this->state)),
            'postal_code'   => $this->postal_code,
            'charge'        => $this->charge,
            'tax_charge'    => get_static_option('tax_percentage', 10),
            'offset_charge' => get_static_option('max_order_total_for_shipping_charge', 1000)
        ];
    }
}

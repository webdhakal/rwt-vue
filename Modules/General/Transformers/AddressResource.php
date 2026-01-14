<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Support\Str;

class AddressResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'            => $this->uuid,
            'type'          => strtolower(Str::afterLast($this->addressable_type, '\\')),
            'name'          => $this->name,
            'first_name'    => $this->first_name,
            'last_name'     => $this->last_name,
            'phone'         => $this->phone,
            'email'         => $this->email,
            'is_primary'    => $this->is_primary,
            'country'       => $this->country,
            'state'         => $this->state,
            'city'          => $this->city_name, // $this->city
            'address_line1' => $this->address_line1,
            'address_line2' => $this->address_line2,
            'landmark'      => $this->landmark,
            'postal_code'   => $this->postal_code,
            'latitude'      => $this->latitude,
            'longitude'     => $this->longitude,
            'address'       => $this->address,
            'full_address'  => $this->full_address,
        ];
    }
}

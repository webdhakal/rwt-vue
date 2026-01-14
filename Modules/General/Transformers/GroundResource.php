<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class GroundResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'               => $this->uuid,
            'name'             => $this->name,
            'sport_type'       => $this->sport_type,
            'description'      => $this->description,
            'terms_conditions' => $this->terms_conditions,
            'length'           => $this->length,
            'width'            => $this->width,
            'surface_type'     => $this->surface_type,
            'capacity'         => $this->capacity,
            'is_indoor'        => $this->is_indoor,
            'custom_fields'    => $this->custom_fields,
            'is_available'     => $this->is_available,
            'status'           => $this->status
        ];
    }
}

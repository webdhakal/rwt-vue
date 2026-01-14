<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class PlayerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'          => $this->uuid,
            'first_name'  => $this->first_name,
            'last_name'   => $this->last_name,
            'name'        => $this->fullname ?? $this->name,
            'initials'    => $this->initials,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'address'     => $this->address,
            'status'      => $this->pivot?->status ?? $this->status,
            'avatar'      => $this->getFirstMediaUrl('avatar'),
            'rank_points' => $this->rank_points
        ];
    }
}

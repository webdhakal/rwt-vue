<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class BranchResource extends JsonResource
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
            'initials'   => $this->initials,
            'first_name' => $this->first_name,
            'last_name'  => $this->last_name,
            'name'       => $this->name ?? $this->fullname,
            'email'      => $this->email,
            'phone'      => $this->phone,
            'status'     => $this->status
        ];
    }
}

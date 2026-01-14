<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class VendorBusinessResource extends JsonResource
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
            'name'          => $this->name,
            'description'   => $this->description,
            'pan_number'    => $this->pan_number,
            'status'        => $this->status
        ];
    }
}

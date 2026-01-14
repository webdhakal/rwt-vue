<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class DeliveryOptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'        => $this->uuid,
            'icon'      => $this->icon,
            'title'     => $this->title,
            'sub_title' => $this->sub_title,
            'status'    => $this->status
        ];
    }
}

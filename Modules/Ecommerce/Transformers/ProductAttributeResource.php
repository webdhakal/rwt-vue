<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ProductAttributeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'    => $this->uuid,
            'name'  => $this->name,
            'terms' => $this->terms
        ];
    }
}

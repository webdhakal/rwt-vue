<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class InventoryHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'       => $this->uuid,
            'modes'    => $this->modes,
            'quantity' => $this->quantity,
            'price'    => $this->price
        ];
    }
}

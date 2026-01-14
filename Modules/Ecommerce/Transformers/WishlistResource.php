<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;

class WishlistResource extends JsonResource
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
            'items'      => WishlistItemResource::collection($this->whenLoaded('items')),
            'categories' => $this->wishlist_categories
        ];
    }
}

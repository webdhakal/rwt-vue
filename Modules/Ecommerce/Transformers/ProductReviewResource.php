<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ProductReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'      => $this->uuid,
            'user'    => [
                'id'         => $this->user?->uuid,
                'name'       => $this->user?->fullname,
                'first_name' => $this->user?->first_name,
                'last_name'  => $this->user?->last_name,
                'email'      => $this->user?->email,
                'avatar'     => $this->user?->getFirstMediaUrl('avatar'),
            ],
            'rating'  => $this->rating,
            'comment' => $this->comment,
        ];
    }
}

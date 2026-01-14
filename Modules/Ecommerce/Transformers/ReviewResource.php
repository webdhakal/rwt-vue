<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ReviewResource extends JsonResource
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
            'rating'  => $this->rating,
            'comment' => $this->comment,
            'user'    => [
                'id'    => $this->user?->uuid,
                'name'  => $this->user?->fullname,
                'email' => $this->user?->email,
                // 'avatar' => $this->user?->getMedia('avatar')->sortByDesc('created_at')->first()->getUrl(),
            ],
        ];
    }
}

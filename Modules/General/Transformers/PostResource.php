<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;
use Modules\Ecommerce\Transformers\CategoryResource;

class PostResource extends JsonResource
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
            'name'        => $this->name,
            'description' => $this->description,
            'category'    => $this->whenLoaded('category', function ($category) {
                return CategoryResource::make($category);
            }),
            'user'        => $this->whenLoaded('user', function ($user) {
                return UserResource::make($user);
            }),
            'reaction'     => $this->whenLoaded('reaction', function ($reaction) {
                return [
                    'id'      => $reaction->id,
                    'post_id' => $reaction->post_id,
                    'user_id' => $reaction->user_id,
                    'is_like' => $reaction->is_like,
                ];
            }),
            'like_count'    => $this->like_count,
            'dislike_count' => $this->dislike_count,
            'react_as'      => $this->react_as,
        ];
    }
}

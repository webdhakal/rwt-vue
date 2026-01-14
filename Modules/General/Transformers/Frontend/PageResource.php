<?php

namespace Modules\General\Transformers\Frontend;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class PageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name'        => $this->name,
            'slug'        => $this->slug,
            'description' => $this->description,
            'content'     => $this->content,
            'status'      => $this->status,
            'order'       => $this->order,
            'image'       => getRandomImage($this->id) ?? $this->getFirstMediaUrl('image'),
            'sections'    => PageSectionResource::collection($this->sections)
        ];
    }
}

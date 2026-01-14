<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class PageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'slug'             => $this->slug,
            'description'      => $this->description,
            'content'          => $this->content,
            'template'         => $this->template,
            'featured_image'   => $this->featured_image,
            'status'           => $this->status,
            'is_homepage'      => $this->is_homepage,
            'order'            => $this->order,
            'parent_id'        => $this->parent_id,
            'published_at'     => humanize_date($this->published_at),
            'sections'         => PageSectionResource::collection($this->sections)
        ];
    }
}

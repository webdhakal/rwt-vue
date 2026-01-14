<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class PageSectionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'section_type' => $this->section_type,
            'title'        => $this->title,
            'subtitle'     => $this->subtitle,
            'content'      => $this->content,
            'data'         => $this->data,
            'settings'     => $this->settings,
            'order'        => $this->order,
            'is_active'    => $this->is_active,
            // 'page'         => PageResource::make($this->page)
        ];
    }
}

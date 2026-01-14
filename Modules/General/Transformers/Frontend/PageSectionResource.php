<?php

namespace Modules\General\Transformers\Frontend;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class PageSectionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'section_type' => $this->section_type,
            'title'        => $this->title,
            'subtitle'     => $this->subtitle,
            'content'      => $this->content,
            'image'        => getRandomImage($this->id) ?? $this->getFirstMediaUrl('image'),
            'order'        => $this->order,
            'data'         => $this->data,
            'settings'     => $this->settings
        ];
    }
}

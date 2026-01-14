<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class MenuResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'     => $this->uuid,
            'name'   => $this->name,
            'status' => $this->status,
            'content' => $this->content,
            // 'href'    => $this->content['href'],
            // 'title'   => $this->content['title'],
            // 'icon'    => $this->content['icon'],
            // 'subMenu' => MenuResource::collection($this->subMenu),
        ];
    }
}

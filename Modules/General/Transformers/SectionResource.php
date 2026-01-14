<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Support\Str;

class SectionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'           => $this->id,
            'section_type' => Str::title($this->section_type),
            'status'       => $this->status
        ];
    }
}

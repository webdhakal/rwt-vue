<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Support\Str;

class SpatieMediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->uuid,
            'file_name'             => $this->file_name,
            'original_name'         => join('.', [$this->name, Str::after($this->file_name, '.')]) ?? null,
            'mime_type'             => $this->mime_type,
            'custom_properties'     => $this->custom_properties,
            'generated_conversions' => $this->generated_conversions,
            'url'                   => $this->original_url,
            'collection_name'       => $this->collection_name,
        ];
    }
}

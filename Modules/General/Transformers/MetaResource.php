<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class MetaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'title'           => $this->title,
            'description'     => $this->description,
            'keywords'        => $this->keywords,
            'robots'          => $this->robots,
            'structured_data' => $this->structured_data
        ];
    }

    public function appendedDateTimeData(): array
    {
        return [];
    }

    public function appendedMetaData(): array
    {
        return [];
    }
}

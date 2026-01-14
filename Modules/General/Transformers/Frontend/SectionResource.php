<?php

namespace Modules\General\Transformers\Frontend;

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
            'image' => $this->getFirstMediaUrl('files')
        ];
    }

    protected function appendedFiles(): array
    {
        return [];
    }

    protected function appendedDateTimeData(): array
    {
        return [];
    }
}

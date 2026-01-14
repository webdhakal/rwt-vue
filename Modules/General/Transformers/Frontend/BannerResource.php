<?php

namespace Modules\General\Transformers\Frontend;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class BannerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'name'         => $this->name,
            'sub_title'    => $this->sub_title,
            'image'        => $this->getFirstMediaUrl('image'),
            'mobile_setup' => $this->when($this->mobile_setup, $this->mobile_setup)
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

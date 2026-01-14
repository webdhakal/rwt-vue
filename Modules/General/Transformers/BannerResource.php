<?php

namespace Modules\General\Transformers;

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
            'id'           => $this->uuid,
            'name'         => $this->name,
            'sub_title'    => $this->sub_title,
            'description'  => $this->description,
            'status'       => $this->status,
            'mobile_setup' => $this->when($this->mobile_setup, $this->mobile_setup)
        ];
    }

    // protected function appendedFiles(): array
    // {
    //     return [];
    // }
}

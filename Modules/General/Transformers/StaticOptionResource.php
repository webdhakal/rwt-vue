<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class StaticOptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'             => $this->uuid,
            'option_name'    => $this->option_name,
            'option_value'   => $this->option_value,
            'option_setting' => $this->option_setting,
            'status'         => $this->status
        ];
    }
}

<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ActivityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id' => $this->uuid
        ];
    }
}

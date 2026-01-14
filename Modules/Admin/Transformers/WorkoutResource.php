<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Ecommerce\Transformers\CategoryResource;

class WorkoutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'          => $this->uuid,
            'name'        => $this->name,
            'duration'    => $this->duration,
            // 'duration'    => humanize_duration($this->duration),
            'level'       => $this->level,
            'category'    => $this->whenLoaded('category', new CategoryResource($this->category)),
            'popularity'  => $this->popularity,
            'description' => $this->description,
        ];
    }
}

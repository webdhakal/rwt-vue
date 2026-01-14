<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        $level = (int) $request->query('level', 4);

        return [
            'id'          => $this->uuid,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'type'        => $this->type,
            'description' => $this->description,
            'status'      => $this->status,
            'parent'      => $this->whenLoaded('parent', function ($parent) {
                return [
                    'id'          => $parent->uuid,
                    'name'        => $parent->name,
                    'slug'        => $parent->slug,
                    'type'        => $parent->type,
                    'description' => $parent->description,
                    'status'      => $parent->status,
                ];
            }),

            'is_parent' => $this->is_parent,

            // 🧩 Recursive children loading up to 3 levels (or based on ?level)
            'children'    => $this->whenLoaded('children', function ($children) use ($request, $level) {
                return $children->map(function ($child) use ($request, $level) {
                    if ($level > 1) {
                        // Recursively nest children if the depth allows
                        return (new self($child))->appendedResource($request);
                    }

                    // Only show direct children
                    return [
                        'id'          => $child->uuid,
                        'name'        => $child->name,
                        'slug'        => $child->slug,
                        'type'        => $child->type,
                        'description' => $child->description,
                        'status'      => $child->status,
                    ];
                });
            }),
        ];
    }
}

<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\GameResource;

class TournamentResource extends JsonResource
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
            'description' => $this->description,
            'start_at'    => humanize_date($this->start_at),
            'end_at'      => humanize_date($this->end_at),
            'status'      => $this->status,
            'games'       => GameResource::collection($this->whenLoaded('games'))
        ];
    }
}

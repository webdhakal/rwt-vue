<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class LoyaltyPointResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'         => $this->uuid,
            'type'       => $this->type,
            'points'     => $this->points,
            'expires_at' => humanize_date_time($this->expires_at)
        ];
    }
}

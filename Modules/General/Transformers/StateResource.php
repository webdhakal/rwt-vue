<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class StateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'state_code' => $this->state_code,
            'longitude'  => $this->longitude,
            'latitude'   => $this->latitude,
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

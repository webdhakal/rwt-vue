<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class CountryResource extends JsonResource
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
            'iso2'       => $this->iso2,
            'phone_code' => $this->phone_code,
            'latitude'   => $this->latitude,
            'longitude'  => $this->longitude,
            'emoji'      => $this->emoji,
            'currency'   => $this->currency,
            'status'     => $this->status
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
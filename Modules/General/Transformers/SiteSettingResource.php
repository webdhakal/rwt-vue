<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class SiteSettingResource extends JsonResource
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
            'site_name'    => $this->site_name,
            'slogan'       => $this->slogan,
            'emails'       => $this->email,
            'phones'       => $this->phone,
            'social_links' => $this->social_links,
        ];
    }
}

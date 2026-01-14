<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class LoyaltyTransactionResource extends JsonResource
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
            'provider'    => [
                'id'   => $this->loyaltyable->id,
                'name' => $this->loyaltyable->fullname,
            ],
            'receiver'    => [
                'id'   => $this->user->id,
                'name' => $this->user->fullname,
            ],
            'points'      => $this->points,
            'description' => $this->description
        ];
    }
}

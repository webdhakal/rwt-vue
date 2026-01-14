<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class MemberResource extends JsonResource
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
            'type'           => $this->type,
            'status'         => $this->status,
            'join_at'        => $this->join_at,
            'expire_at'      => $this->expire_at,
            'amount'         => $this->amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
        ];
    }
}

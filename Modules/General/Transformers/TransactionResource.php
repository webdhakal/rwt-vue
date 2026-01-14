<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'            => $this->uuid,
            'amount'        => $this->amount,
            'type'          => $this->type,
            'status'        => $this->status,
            'balance_after' => $this->balance_after,
            'meta'          => $this->meta,
        ];
    }
}

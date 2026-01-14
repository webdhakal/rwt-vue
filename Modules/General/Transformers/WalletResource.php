<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class WalletResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->uuid,
            'name'           => $this->name,
            'balance'        => $this->balance,
            'currency'       => $this->currency,
            'used_balance'   => $this->used_balance,
            'status'         => $this->status,
            'overdue_carry'  => $this->meta['overdue_carry'] ?? false,
            'recurring_type' => $this->recurring_type,
            'start_date'     => humanize_date($this->start_date),
            'end_date'       => humanize_date($this->end_date),
            'created_at'     => humanize_date($this->created_at),
            'remaining_days' => $this->remaining_days,
        ];
    }
}

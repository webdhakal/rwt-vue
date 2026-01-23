<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\General\Transformers\WalletResource;

class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'               => $this->uuid,
            'name'             => $this->fullname,
            'phone'            => $this->phone,
            'email'            => $this->email,
            'abn_number'       => $this->abn_number,
            'status'           => $this->status,
            'original_balance' => $this->original_balance,
            'balance'          => $this->balance,
            'has_wallet'       => $this->has_active_wallet,
            'is_default'       => $this->when($this->is_default, $this->is_default),
            'wallet'           => WalletResource::make($this->wallet($this->walletName())),
            'sites'            => SiteResource::collection($this->whenLoaded('sites')),
            'staffs'           => StaffResource::collection($this->whenLoaded('staffs')),
        ];
    }
}

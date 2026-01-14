<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\General\Transformers\WalletResource;

class UserResource extends JsonResource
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
            'name'           => $this->fullname,
            'first_name'     => $this->first_name,
            'last_name'      => $this->last_name,
            'email'          => $this->email,
            'email_verified' => (bool) $this->email_verified_at,
            'phone'          => $this->phone,
            'status'         => $this->status,
            'role'           => $this->getRoleNames()->first(),
            'has_company'    => $this->company()->exists(),
            'staffs'         => UserResource::collection($this->whenLoaded('staffs')),
            'sites'          => CompanyResource::collection($this->whenLoaded('sites')),
            'current_site'   => $this->when(request()->auth, CompanyResource::make($this->current_site), null),
        ];
    }
}

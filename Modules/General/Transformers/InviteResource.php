<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;
use Modules\General\Enums\InviteStatusEnum;

class InviteResource extends JsonResource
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
            'inviter'     => UserResource::make($this->whenLoaded('inviter')),
            'invitable'   => UserResource::make($this->whenLoaded('invitable')),
            'type'        => $this->type,
            'share_link'  => $this->when($this->status === InviteStatusEnum::PENDING->value, fn() => url(route('api.invites.accept', $this->token))),
            'accepted_at' => humanize_date_time($this->accepted_at),
            'status'      => $this->status,
        ];
    }
}

<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\UserResource;

class InvitationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'        => $this->uuid,
            'sender'    => UserResource::make($this->whenLoaded('sender')),
            'receivers' => UserResource::collection($this->invitation_receivers),
            'status'    => $this->status,
            'mode'      => $this->mode,
            'token'     => $this->token,
            'invitable' => $this->whenLoaded('invitable', function () {
                if (!$this->invitable) {
                    return null;
                }

                $data = collect($this->invitable)->only(['id', 'name']);
                $data->put('id', $data->pull('uuid'));

                return $data;
            })
        ];
    }
}

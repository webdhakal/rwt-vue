<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class FaqResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'       => $this->uuid,
            'question' => $this->question,
            'answer'   => $this->answer,
            'order'    => $this->order,
            'status'   => $this->status,
        ];
    }
}

<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class VendorBankResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'                  => $this->uuid,
            'bank_name'           => $this->bank_name,
            'account_holder_name' => $this->account_holder_name,
            'account_number'      => $this->account_number,
            'ifsc_code'           => $this->ifsc_code
        ];
    }
}

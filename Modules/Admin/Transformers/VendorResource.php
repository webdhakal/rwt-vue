<?php

namespace Modules\Admin\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Ecommerce\Transformers\CategoryResource;
use Modules\Ecommerce\Transformers\ProductResource;

class VendorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        // if (!request()->routeIs('admin.*')) {
        //     $name = $this->businesses?->name;
        // }

        return [
            'id'               => $this->uuid,
            'overview'         => $this->overview,
            'initials'         => $this->initials,
            'first_name'       => $this->first_name,
            'last_name'        => $this->last_name,
            'name'             => $this->name ?? $this->fullname,
            'email'            => $this->email,
            'phone'            => $this->phone,
            'address'          => $this->address,
            'status'           => $this->status,
            'is_verified'      => $this->is_verified,
            'rank_points'      => $this->rank_points,
            'auto_upload_mode' => $this->auto_upload_mode,
            'auto_sms_mode'    => $this->auto_sms_mode,
            'auto_email_mode'  => $this->auto_email_mode,
            'businesses'       => VendorBusinessResource::make($this->whenLoaded('businesses')),
            'banks'            => VendorBankResource::collection($this->whenLoaded('banks')),
            'products'         => ProductResource::collection($this->whenLoaded('products')),
            'categories'       => CategoryResource::collection($this->whenLoaded('categories')),
            'commission'       => VendorCommissionResource::make($this->whenLoaded('commission'))
        ];
    }
}

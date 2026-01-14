<?php

namespace Modules\General\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class CouponResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'                    => $this->uuid,
            'code'                  => $this->code,
            'name'                  => $this->name,
            'description'           => $this->description,
            'type'                  => $this->type,
            'value'                 => $this->value,
            'min_order_amount'      => $this->min_order_amount,
            'max_discount_amount'   => $this->max_discount_amount,
            'usage_limit'           => $this->usage_limit,
            'usage_limit_per_user'  => $this->usage_limit_per_user,
            'times_used'            => $this->times_used,
            'starts_at'             => $this->starts_at,
            'expires_at'            => $this->expires_at,
            'is_active'             => $this->is_active,
            'first_order_only'      => $this->first_order_only,
            'applicable_products'   => $this->applicable_products,
            'applicable_categories' => $this->applicable_categories,
            'excluded_products'     => $this->excluded_products,
        ];
    }
}

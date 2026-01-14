<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class ProductRefundResource extends JsonResource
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
            'order_id'         => $this->order_id,
            'product_id'       => $this->product_id,
            'refund_reason_id' => $this->refund_reason_id,
            'refunded_by_type' => $this->refunded_by_type,
            'refunded_by_id'   => $this->refunded_by_id,
            'quantity'         => $this->quantity,
            'refund_amount'    => $this->refund_amount,
            'refund_status'    => $this->refund_status,
            'refund_method'    => $this->refund_method,
            'refund_date'      => $this->refund_date,
            'refund_note'      => $this->refund_note,
        ];
    }
}

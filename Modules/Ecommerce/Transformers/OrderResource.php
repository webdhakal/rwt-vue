<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;
use Modules\Admin\Transformers\AddedByResource;
use Modules\Admin\Transformers\CompanyResource;
use Modules\Admin\Transformers\UserResource;
use Modules\General\Transformers\AddressResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'              => $this->uuid,
            'order_code'      => $this->order_code,
            'order_by'        => $this->order_by,
            'site'            => CompanyResource::make($this->whenLoaded('site')),
            'assign_to'       => AddedByResource::make($this->assign_to),
            'user'            => UserResource::make($this->orderable ?? $this->user),
            'tax_amount'      => $this->tax_amount,
            'sub_total'       => $this->sub_total,
            'grand_total'     => $this->grand_total,
            'payment_method'  => $this->payment_method,
            'payment_status'  => $this->payment_status,
            'status'          => $this->status,
            'shipping_amount' => $this->shipping_amount,
            'shipping_method' => $this->shipping_method,
            'delivery_method' => $this->delivery_method,
            'delivery_man'    => UserResource::make($this->deliverable),
            'dispatch_time'   => humanize_date($this->dispatch_time),
            'notes'           => $this->notes,
            'discount_amount' => $this->discount_amount,
            'orderItems'      => OrderItemResource::collection($this->orderItems),
            'addresses'       => AddressResource::collection($this->order_addresses),
            'delivery_proof'  => $this->delivery_proof,
            'updated_at'      => humanize_date($this->updated_at)
        ];
    }
}

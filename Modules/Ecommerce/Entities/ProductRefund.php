<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Modules\Ecommerce\Events\InventoryUpdatedEvent;

class ProductRefund extends Model
{
    protected static $filters = [];
    protected static $hasRelations = [];

    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'refund_reason_id',
        'refunded_by_type',
        'refunded_by_id',
        'quantity',
        'refund_amount',
        'refund_status',
        'refund_method',
        'refund_date',
        'refund_note',
    ];

    public static function booted()
    {
        parent::booted();

        static::created(function ($refund) {
            InventoryUpdatedEvent::dispatch($refund->variant, 'Product Refund', $refund['quantity']);
        });
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}

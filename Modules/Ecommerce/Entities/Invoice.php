<?php

namespace Modules\Ecommerce\Entities;

use App\Traits\HasSlugAndUuid;
use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

// use Modules\Ecommerce\Database\Factories\InvoiceFactory;

// use Modules\Ecommerce\Entities\Order;


class Invoice extends Model
{
    use HasFactory, HasSlugAndUuid;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'invoice_number',
        'total_amount',
        'tax',
        'discount',
        'payment_status',
        'payment_method',
        'currency',
        'status',
        'uuid'
    ];

    protected $slug = false;

    protected $with = ['order', 'order.orderItems'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}

<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Modules\Ecommerce\Entities\Cart;
use Modules\Ecommerce\Entities\Product;

class CartItem extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'cart_id',
        'variant_id',
        'quantity',
        'price',
        'for_later',
        'total_price'
    ];

    protected $casts = [
        'price'       => 'float',
        'total_price' => 'float',
        'for_later'   => 'boolean'
    ];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function product()
    {
        return $this->hasOneThrough(
            Product::class,
            ProductVariant::class,
            'id',
            'id',
            'variant_id',
            'product_id'
        );
    }
}

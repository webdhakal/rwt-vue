<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\CartItem;

class Cart extends Model
{
    protected static $hasRelations = ['items'];

    protected $fillable = [
        'user_id',
        'total',
        'is_guest',
        'expires_at'
    ];

    protected $appends = ['cart_count'];

    protected $casts = [
        'total'      => 'float',
        'is_guest'   => 'boolean',
        'expires_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function getCartCountAttribute()
    {
        return $this->items()->sum('quantity');
    }

    public function variants()
    {
        return $this->belongsToMany(ProductVariant::class, 'cart_items', 'cart_id', 'variant_id');
    }
}

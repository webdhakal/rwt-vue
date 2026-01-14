<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Modules\Admin\Entities\User;

class WishlistItem extends Model
{
    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = [];

    protected $fillable = [
        'wishlist_id',
        'product_id',
    ];

    public function wishlist()
    {
        return $this->belongsTo(Wishlist::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // public function variant()
    // {
    //     return $this->hasOneThrough(
    //         Product::class,
    //         ProductVariant::class,
    //         'id',
    //         'id',
    //         'product_id',
    //         'product_id'
    //     );
    // }
}

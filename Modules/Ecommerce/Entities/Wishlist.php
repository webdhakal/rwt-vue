<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use App\Services\QueryService;
use Modules\Admin\Entities\User;

class Wishlist extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'user_id'
    ];

    public static function booted()
    {
        parent::booted();
        static::creating(function ($wishlist) {
            $wishlist->user_id = request()->auth->id;
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function getWishlistCategoriesAttribute()
    {
        return QueryService::getCategoryCounts();
    }
}

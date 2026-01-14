<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Admin\Entities\User;

class ProductReview extends Model
{
    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = ['product', 'user'];

    protected $fillable = [
        'product_id',
        'user_id',
        'order_id',
        'rating',
        'comment',
        'status'
    ];

    protected $dates = ['created_at', 'updated_at'];
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'rating'     => 'double',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

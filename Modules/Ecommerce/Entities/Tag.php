<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class Tag extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'slug'
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_tag', 'tag_id', 'product_id');
    }
}

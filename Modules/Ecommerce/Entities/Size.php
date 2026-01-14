<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class Size extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'size_code',
        'slug'
    ];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}

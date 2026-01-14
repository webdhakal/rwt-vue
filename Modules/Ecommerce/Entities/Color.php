<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class Color extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'color_code',
        'slug'
    ];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}

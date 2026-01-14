<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class ShippingMethod extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'is_default',
        'status'
    ];
}

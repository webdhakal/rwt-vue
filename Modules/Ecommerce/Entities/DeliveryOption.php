<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class DeliveryOption extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'icon',
        'title',
        'sub_title',
        'status',
    ];
}

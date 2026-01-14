<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class VehicleType extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'status'
    ];
}

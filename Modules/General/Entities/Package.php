<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;


class Package extends Model
{


    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'duration',
        'price',
    ];
}

<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Country extends Model
{
    const DEFAULT_COUNTRY = 'AU';
    const DEFAULT_COUNTRY_ID = 14;

    protected static $hasRelations = [];

    protected $fillable = [];
}

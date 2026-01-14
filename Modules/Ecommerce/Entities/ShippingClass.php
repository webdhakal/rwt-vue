<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use App\Traits\HasSlugAndUuid;

class ShippingClass extends Model
{
    protected $fillable = [
        'name',
        'is_default',
        'status'
    ];

    protected $casts = [
        'is_default' => 'boolean'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function charges()
    {
        return $this->hasMany(ShippingCharge::class);
    }
}

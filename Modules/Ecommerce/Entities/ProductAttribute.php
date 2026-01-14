<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class ProductAttribute extends Model
{
    protected $fillable = [
        'name',
        'terms',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    protected $casts = [
        'terms' => 'array'
    ];
}

<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class TaxPolicy extends Model
{
    protected $fillable = [
        'name',
        'status',
        'increment_type',
        'increment_value',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

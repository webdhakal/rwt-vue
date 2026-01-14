<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Menu extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status',
        'content'
    ];

    // FOR RELATIONSHIPS
    protected static $hasRelations            = [];

    // FOR FILTERS
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    // FOR DATATABLES
    protected array $searchableTable     = ['name'];
    protected array $allowedFiltersTable = ['status:active', 'status:deactive'];
    protected array $allowedSortsTable   = ['name'];

    // FOR ACTIVITY LOG
    protected array $activityLogFields = ['name'];

    protected $casts = [
        'status'  => 'boolean',
        'content' => 'array',
    ];
}

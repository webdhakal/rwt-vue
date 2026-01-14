<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;

class VendorCommission extends Model
{
    protected $fillable = [
        'user_id',
        'commission_type',
        'amount',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

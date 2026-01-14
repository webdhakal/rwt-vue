<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class CsvFile extends Model
{
    protected $uuid = false;

    protected $fillable = [
        'name',
        'status',
        'rows_processed',
        'rows_failed',
        'error_message',
        'user_id'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

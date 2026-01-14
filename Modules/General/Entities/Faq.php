<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Faq extends Model
{
    protected $fillable = [
        'question',
        'answer',
        'status',
        'order',
    ];

    protected $casts = [
        'status' => 'boolean',
        'order' => 'integer',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [
        'status'
    ];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

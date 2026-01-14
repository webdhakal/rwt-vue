<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Meta extends Model
{
    protected $uuid = false;

    protected $fillable = [
        'metaable_id',
        'metaable_type',
        'title',
        'keywords',
        'description',
        'robots',
        "structured_data"
    ];

    protected $casts = [
        'structured_data' => 'array',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function metaable()
    {
        return $this->morphTo();
    }
}

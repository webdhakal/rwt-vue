<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class PageSection extends Model
{
    protected $uuid = false;

    protected $fillable = [
        'page_id',
        'section_type',
        'title',
        'subtitle',
        'content',
        'data',
        'settings',
        'order',
        'is_active'
    ];

    protected $casts = [
        'data'     => 'array',
        'settings' => 'array',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }
}

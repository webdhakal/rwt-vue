<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Section extends Model
{
    protected $uuid = false;

    protected $fillable = [
        'section_type',
        'title',
        'subtitle',
        'content',
        'custom_fields',
        'order',
        'is_active',
        'status'
    ];

    protected $casts = [
        'order'  => 'boolean',
        'status' => 'boolean',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function registerMediaCollections(): void
    {
        // $this->addMediaCollection('files')->singleFile(false); // Multi-file collection
        $this->addMediaCollection('files')->singleFile(true); // Single-file collection
    }
}

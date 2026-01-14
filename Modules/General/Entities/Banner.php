<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Banner extends Model
{
    protected $fillable = [
        'name',
        'sub_title',
        'description',
        'mobile_setup',
        'status',
        'custom_fields'
    ];

    protected $casts = [
        'mobile_setup' => 'array',
        'status'       => 'boolean',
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
        $this->addMediaCollection('image')->singleFile(true); // Single-file collection
    }

    public function setMobileSetupAttribute($value)
    {
        if (is_null($value)) {
            return;
        }

        $existing = json_decode($this->attributes['mobile_setup'] ?? '{}', true);

        // If "remove" key exists, remove specified keys
        if (isset($value['remove']) && is_array($value['remove'])) {
            foreach ($value['remove'] as $key) {
                unset($existing[$key]);
            }

            unset($value['remove']); // Clean up to avoid merging
        }

        // Merge the remaining values (append/update)
        $merged = array_merge($existing, $value);

        // Encode and save back to attribute
        $this->attributes['mobile_setup'] = json_encode($merged);
    }
}

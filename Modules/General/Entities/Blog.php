<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use App\Traits\HasSlugAndUuid;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Blog extends Model
{
    use HasSlugAndUuid;

    protected $fillable = [
        'name',
        'slug',
        'sub_title',
        'description',
        'content',
        'categories',
        'tags',
        'status',
        'custom_fields',
    ];

    protected $casts = [
        'status' => 'boolean'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->singleFile();
    }

    public function meta(): MorphOne
    {
        return $this->morphOne(Meta::class, 'metaable');
    }
}

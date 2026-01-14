<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'status'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->singleFile();
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}

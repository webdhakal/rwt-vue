<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use App\Traits\HasSlugAndUuid;

class Badge extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'for',
        'sale_count',
        'type',
        'status'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}

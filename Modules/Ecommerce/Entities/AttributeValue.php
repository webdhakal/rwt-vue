<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class AttributeValue extends Model
{
    protected $uuid = false;

    protected $fillable = [
        'attribute_id',
        // 'value',
        'custom_fields'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function attribute()
    {
        return $this->belongsTo(Attribute::class);
    }
}

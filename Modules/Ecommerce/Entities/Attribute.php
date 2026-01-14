<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Illuminate\Support\Arr;

class Attribute extends Model
{
    protected $uuid = false;

    protected $with = ['attribute_values'];
    protected $fillable = [
        'name',
        'active'
    ];

    protected static $hasRelations = ['attribute_values'];

    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function attribute_values()
    {
        return $this->hasMany(AttributeValue::class);
    }

    public function getValuesAttribute()
    {
        return Arr::join($this->attribute_values->pluck('value')->toArray(), ', ');
    }
}

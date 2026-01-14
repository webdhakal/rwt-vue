<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class ProductUom extends Model
{
    protected $fillable = ['quantity'];
    
    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

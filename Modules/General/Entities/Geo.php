<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Geo extends Model
{
    protected $fillable = [''];
    
    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

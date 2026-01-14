<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;

class CompanyPricing extends Model
{
    protected $table = 'company_pricing';
    protected $fillable = [
        'company_id',
        'variant_id',
        'price',
        'base_price',
        'cost_per_item',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}

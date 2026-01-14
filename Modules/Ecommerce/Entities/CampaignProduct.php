<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class CampaignProduct extends Model
{
    protected $table = 'campaign_product';

    protected $fillable = [
        'campaign_id',
        'product_id',
        'variant_id',
        'price',
        'units_sold'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

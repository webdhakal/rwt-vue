<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

class Campaign extends Model
{
    protected $fillable = [
        'name',
        'subtitle',
        'start_date',
        'end_date',
        'status',
        'addedable_id',
        'addedable_type',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    protected static $hasRelations = ['products'];

    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'campaign_product', 'campaign_id', 'product_id')
            ->withPivot('price');
    }

    public function activeScope($query)
    {
        return $query->where('start_date', '<=', now())
            ->where('end_date', '>=', now());
    }

    // Minimum price among campaign products (based on pivot)
    public function minimumPrice()
    {
        return $this->products->min(fn($product) => $product->pivot->price);
    }
}

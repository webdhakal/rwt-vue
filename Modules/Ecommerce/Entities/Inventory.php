<?php

namespace Modules\Ecommerce\Entities;

use App\Traits\HasSlugAndUuid;
use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Modules\Administration\Entities\Branch;

class Inventory extends Model
{
    use HasFactory, HasSlugAndUuid;
    protected $slug = false;

    protected $fillable = [
        'product_id',
        'variant_id',
        'product_refund_id',
        'stock_count',
        'sold_count',
        'custom_fields'
    ];

    protected $with = ['product', 'productVariant', 'productRefund', 'inventoryHistory'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function productRefund()
    {
        return $this->belongsTo(ProductRefund::class);
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function inventoryHistory()
    {
        return $this->hasMany(InventoryHistory::class);
    }
}

<?php

namespace Modules\Ecommerce\Entities;

use App\Traits\HasSlugAndUuid;
use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Ecommerce\Entities\Inventory;

class InventoryHistory extends Model
{
    use HasFactory, HasSlugAndUuid;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'inventory_id',
        'modes',
        'quantity', 
        'price'
    ];

    protected $slug = false;

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }
}

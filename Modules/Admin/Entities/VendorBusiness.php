<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;
use Modules\General\Entities\Address;

class VendorBusiness extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'name',
        'description',
        'pan_number',
        'custom_fields'
    ];

    protected $casts = [
        'custom_fields'   => 'array'
    ];

    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = ['address'];

    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function vendor()
    {
        return $this->belongsTo(User::isVendor()->class, 'user_id', 'id');
    }

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }
}

<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;

class VendorBank extends Model
{
    protected $fillable = [
        'user_id',
        'bank_name',
        'account_holder_name',
        'account_number',
        'ifsc_code',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function vendor()
    {
        return $this->belongsTo(User::class);
    }
}

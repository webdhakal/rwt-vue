<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class LoyaltyTransaction extends Model
{
    protected $fillable = [
        'loyaltyable_id',
        'loyaltyable_type',
        'amount_spent',
        'points',
        'type',
        'expires_at',
        'referenceable_id',
        'referenceable_type',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function loyaltyable()
    {
        return $this->morphTo();
    }

    public function referenceable()
    {
        return $this->morphTo();
    }
}

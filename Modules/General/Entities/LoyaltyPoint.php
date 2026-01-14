<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class LoyaltyPoint extends Model
{
    protected $fillable = [
        'amount_spent',
        'points',
        'type',
        'expires_at',
    ];

    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = [];

    protected static array $filterableColumns = [
        'type',
        'expires_at',
        'created_at',
    ];

    protected static array $columnMappings = [];
    protected static array $searchableColumns = ['type'];

    protected $casts = [
        'expires_at' => 'datetime',
        'points'     => 'integer',
    ];

    protected static function booted()
    {
        parent::booted();
    }
}

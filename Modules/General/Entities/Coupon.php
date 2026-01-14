<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use App\Traits\HasSlugAndUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'min_order_amount',
        'max_discount_amount',
        'usage_limit',
        'usage_limit_per_user',
        'times_used',
        'starts_at',
        'expires_at',
        'is_active',
        'first_order_only',
        'applicable_products',
        'applicable_categories',
        'excluded_products',
    ];

    protected $casts = [
        'value'                 => 'decimal:2',
        'min_order_amount'      => 'decimal:2',
        'max_discount_amount'   => 'decimal:2',
        'starts_at'             => 'datetime',
        'expires_at'            => 'datetime',
        'is_active'             => 'boolean',
        'first_order_only'      => 'boolean',
        'applicable_products'   => 'array',
        'applicable_categories' => 'array',
        'excluded_products'     => 'array',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = ['is_active', 'type'];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = ['name'];


    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->starts_at && now()->lt($this->starts_at)) return false;
        if ($this->expires_at && now()->gt($this->expires_at)) return false;
        if ($this->usage_limit && $this->times_used >= $this->usage_limit) return false;
        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(fn($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
    }
}

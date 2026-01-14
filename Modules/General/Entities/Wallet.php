<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\General\Enums\WalletRecurringTypeEnum;

class Wallet extends Model
{
    protected $fillable = [
        'holder_type',
        'holder_id',
        'name',
        'balance',
        'currency',
        'recurring_type',
        'status',
        'start_date',
        'meta',
    ];

    protected $casts = [
        'balance'            => 'double',
        'meta'               => 'array',
        'meta.overdue_carry' => 'boolean',
        'start_date'         => 'date',
        'recurring_type'     => WalletRecurringTypeEnum::class,
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function holder(): MorphTo
    {
        return $this->morphTo();
    }

    public function initializeBalance($value)
    {
        if (! $this->balance) {
            $this->balance = $value;
        }
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getUsedBalanceAttribute(): float
    {
        return abs((float) $this->transactions()->sum('amount'));
    }

    public function getOriginalBalanceAttribute(): float
    {
        return (float) ($this->holder?->original_balance ?? 0);
    }

    public function getEndDateAttribute(): ?Carbon
    {
        if (! $this->start_date || ! $this->recurring_type) {
            return null;
        }

        return match ($this->recurring_type) {
            WalletRecurringTypeEnum::WEEKLY    => $this->start_date->copy()->addWeek(),
            WalletRecurringTypeEnum::FORTNIGHT => $this->start_date->copy()->addWeeks(2),
            WalletRecurringTypeEnum::MONTHLY   => $this->start_date->copy()->addMonth(),
            WalletRecurringTypeEnum::ANNUALY   => $this->start_date->copy()->addYear(),
        };
    }

    public function getRemainingDaysAttribute(): ?string
    {
        if (! $this->end_date) {
            return null;
        }

        $days = now()->startOfDay()->diffInDays(
            $this->end_date->startOfDay(),
            false // keep negative
        );

        if ($days === 0) {
            return 'Ends today';
        }

        if ($days > 0) {
            return $days === 1
                ? '1 day left'
                : "{$days} days left";
        }

        $days = abs($days);

        return $days === 1
            ? 'Expired 1 day ago'
            : "Expired {$days} days ago";
    }
}

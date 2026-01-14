<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Admin\Events\CompanyCreatedEvent;
use Modules\Admin\Observers\CompanyObserver;
use Modules\Ecommerce\Entities\ProductVariant;
use Modules\General\Entities\Address;
use Modules\General\Traits\HasWallet;

#[ObservedBy(CompanyObserver::class)]
class Company extends Model
{
    use HasWallet;

    protected $fillable = [
        'name',
        'email',
        'status',
        'phone',
        'abn_number',
        'original_balance',
        'password',
        'is_active',
        'parent_id',
        'added_by',
        'custom_fields'
    ];

    protected $casts = [
        'status'           => 'boolean',
        'is_active'        => 'boolean',
        'original_balance' => 'double',
        'custom_fields'    => 'array'
    ];

    protected $with = ['staffs', 'address'];

    protected static $hasRelations = ['address'];

    protected static array $filterableColumns = [
        'parent.id'
    ];

    protected static array $columnMappings    = [
        'parent.id' => ['parent.uuid']
    ];

    protected static array $searchableColumns = ['name', 'abn_number', 'phone'];

    protected static function booted()
    {
        parent::booted();

        static::created(function ($company) {
            event(new CompanyCreatedEvent($company, request()->auth));
        });

        static::saving(function ($company) {
            if (request()->has('is_site') && request()->auth->CurrentSite) {
                $company->parent()->associate(request()->auth->CurrentSite->id);
            }

            if (request()->has('wallet')) {
                $wallet = $company->getOrCreateWallet($company->walletName());
                $wallet->initializeBalance(request()->original_balance);
                $wallet->fill(request()->wallet)->save();
            }
        });
    }

    public function getHasActiveWalletAttribute(): bool
    {
        return $this->wallets($this->walletName())
            ->exists();
    }

    public function getIsDefaultAttribute(): bool|null
    {
        if (!request()->auth) {
            return null;
        }

        $authId = request()->auth->id;

        return $this->users()
            ->wherePivot('user_id', $authId)
            ->wherePivot('is_active', 1)
            ->exists();
    }

    public function parent()
    {
        return $this->belongsTo(Company::class, 'parent_id');
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function scopeWithoutAddressKey($query)
    {
        $query->whereJsonDoesntContainKey('custom_fields->is_address')
            ->orWhere('custom_fields->is_address', false);
    }

    public function scopeWithAddressKey($query)
    {
        $query->whereJsonContainsKey('custom_fields->is_address')
            ->orWhere('custom_fields->is_address', true);
    }

    public function sites()
    {
        return $this->hasMany(Company::class, 'parent_id')->whereNotNull('parent_id');
    }

    public function admin(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user', 'company_id', 'user_id')
            ->whereHas('roles', function ($q) {
                $q->where('name', UserRoleEnum::ADMIN->value);
            });
    }

    // make company where has company_user -> user_id with authId and return only that companies
    public function users()
    {
        return $this->belongsToMany(User::class, 'company_user', 'company_id', 'user_id')
            ->withPivot(['is_active']);
    }

    public function variants()
    {
        return $this->belongsToMany(ProductVariant::class, 'company_pricing', 'company_id', 'variant_id')->withPivot(['price', 'base_price', 'cost_per_item']);
    }

    public function staffs()
    {
        return $this->belongsToMany(User::class, 'company_user', 'company_id', 'user_id')
            ->whereHas('roles', function ($q) {
                $q->where('name', UserRoleEnum::STAFF->value);
            });
    }

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    public function getBalanceAttribute()
    {
        return $this->balance($this->walletName());
    }
}

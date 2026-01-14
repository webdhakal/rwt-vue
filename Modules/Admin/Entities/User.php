<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;
use App\Enums\UserRoleEnum;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Modules\General\Entities\Address;
use Modules\General\Entities\Post;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Admin\Database\Factories\UserFactory;
use Modules\Admin\Observers\UserObserver;
use Modules\Booking\Entities\Appointment;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Entities\Product;
use Modules\General\Entities\Currency;
use Modules\General\Entities\LoyaltyPoint;
use Modules\General\Entities\LoyaltyTransaction;
use Modules\General\Entities\Wallet;
use Modules\General\Traits\Followable;
use Modules\General\Traits\HasWallet;
use Spatie\Permission\Models\Role;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;

#[ObservedBy(UserObserver::class)]
class User extends Model implements CanResetPasswordContract
{
    use HasFactory, HasApiTokens, HasRoles, SoftDeletes, CanResetPassword;

    protected $guard_name = "web";

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        // 'middle_name',
        'last_name',
        'email',
        'status',
        'phone',
        'password',
        'facebook_id',
        'google_id',
        'is_active',
        'fcm_token',
        'otp',
        'otp_expired_at',
        'email_verified_at',
        'custom_fields',
        'otp_expires_at',
        'added_by'
    ];

    protected static $hasRelations = ['address'];
    protected static $hasBelongsToRelations = [];

    protected static array $filterableColumns = [
        'name',
        'email',
        'phone',
        'status',
        'created_at'
    ];

    protected static array $columnMappings = [
        'name'      => ['first_name', 'last_name'],
        'full_name' => ['first_name', 'last_name'],
    ];

    /**
     * Define which columns can be searched
     * Used for general search functionality
     */
    protected static array $searchableColumns = [
        'name',
        'email',
        'phone'
    ];

    protected $hasSingleMedia = true;

    /*
    player stats: goals | assists | saves | fouls | minutes_played
    */

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'custom_fields'     => 'array',
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    protected static function newFactory()
    {
        return UserFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')->singleFile();

        $this->addMediaCollection('csv_files')
            ->acceptsMimeTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel']);
    }

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'user_id', 'id');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'user_id', 'id');
    }

    public function orders()
    {
        return $this->morphMany(Order::class, 'orderable');
    }

    public function deliveryman()
    {
        return $this->morphOne(Order::class, 'deliverable');
    }

    public function isAdmin()
    {
        return $this->roles()->whereIn('name', UserRoleEnum::admins())->exists();
    }

    public function isSuperAdmin()
    {
        return $this->roles()->whereIn('name', UserRoleEnum::superAdmin())->exists();
    }

    public function isVendor()
    {
        return $this->roles()->whereIn('name', UserRoleEnum::vendors())->exists();
    }

    /**
     * Get the user's loyalty transactions.
     */
    public function loyalty()
    {
        return $this->morphMany(LoyaltyTransaction::class, 'referenceable');
    }

    public function currencies()
    {
        return $this->morphToMany(Currency::class, 'used_by', 'user_currencies');
    }

    public function getTotalLoyaltyPointsAttribute()
    {
        return $this->loyalty()->sum('points');
    }

    public function getRoleAttribute()
    {
        return $this->getRoleNames()->first();
    }

    public function sites()
    {
        return $this->belongsToMany(Company::class, 'company_user', 'user_id', 'company_id')
            ->withPivot('is_active')
            ->withAddressKey();
    }

    public function getCurrentSiteAttribute()
    {
        return $this->belongsToMany(Company::class, 'company_user', 'user_id', 'company_id')
            ->wherePivot('is_active', true)
            // ->withoutAddressKey()
            ->first();
    }

    public function staffs()
    {
        return $this->hasMany(User::class, 'added_by')
            ->whereNotNull('added_by') // only users added by someone
            ->whereHas('addedBy.roles', function ($q) {
                $q->whereIn('name', UserRoleEnum::allAdmins()); // addedBy must be admin or superadmin
            })
            ->where(function ($q) {
                // Exclude users with ADMIN role if addedBy is SUPERADMIN
                $q->whereDoesntHave('roles', function ($q2) {
                    $q2->where('name', UserRoleEnum::ADMIN);
                });
            });
    }

    public function company()
    {
        // behave like hasOne
        return $this->belongsToMany(Company::class, 'company_user', 'user_id', 'company_id')
            ->whereNull('companies.parent_id')
            ->withoutAddressKey()
            ->limit(1);
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_user', 'user_id', 'company_id');
    }

    public function scopeForCompany($query, int $companyId)
    {
        return $query->whereHas(
            'companies',
            fn($q) =>
            $q->where('companies.id', $companyId)
                ->orWhere('companies.parent_id', $companyId)
            // ->wherePivot('is_active', true)
        );
    }
}

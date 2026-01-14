<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;
use App\Services\QueryService;
use App\Traits\HasSlugAndUuid;
use Laravel\Sanctum\HasApiTokens;
use Modules\Admin\Entities\VendorBusiness;
use Modules\Admin\Entities\VendorCommission;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Product;
use Modules\General\Entities\Address;
use Spatie\Permission\Traits\HasRoles;

class Vendor extends Model
{
    use HasSlugAndUuid, HasRoles, HasApiTokens;

    protected $fillable = [
        'first_name',
        'last_name',
        'name',
        'username',
        'email',
        'phone',
        'status',
        'email_verified_at',
        'password',
        'is_active',
        'is_verified',
        'fcm_token',
        'otp',
        'auto_upload_mode',
        'auto_sms_mode',
        'auto_email_mode',
        'custom_fields'
    ];

    protected $casts = [
        'is_verified'   => 'boolean'
    ];

    protected static $hasRelations = ['address', 'businesses', 'banks', 'categories', 'commission'];

    protected static array $filterableColumns = ['status'];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->singleFile();
    }

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    public function banks()
    {
        return $this->hasMany(VendorBank::class, 'user_id', 'id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    public function businesses()
    {
        // return $this->hasMany(VendorBusiness::class, 'user_id', 'id');
        return $this->hasOne(VendorBusiness::class, 'user_id', 'id')->latestOfMany();
    }

    public function commission()
    {
        return $this->hasOne(VendorCommission::class, 'user_id', 'id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'vendor_category', 'user_id', 'category_id')->whereType('business');
    }

    public function getOverviewAttribute()
    {
        return QueryService::vendorOverview(vendorId: $this->id);
    }

    /**
     * Get vendor's products followers might be interested in
     */
    public function getRecommendedProducts()
    {
        $followerIds = $this->followers()->pluck('follower_id');

        // Get products similar to what followers have purchased
        return Product::where('user_id', $this->id)
            ->whereHas('orders', fn($q) => $q->whereIn('user_id', $followerIds))
            ->withCount('orders')
            ->orderBy('orders_count', 'desc')
            ->limit(10)
            ->get();
    }
}

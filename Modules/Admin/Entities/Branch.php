<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Booking\Entities\Appointment;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Entities\Product;
use Modules\General\Entities\Address;
use Modules\General\Entities\Currency;

class Branch extends Model
{
    protected $fillable = [
        'name',
        'status',
        'start_time',
        'break_time',
        'end_time',
        'currency_id',
        'custom_fields'
    ];

    protected static $hasRelations = ['address'];
    protected static $hasBelongsToRelations = ['currency'];

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    // public function services(): BelongsToMany
    // {
    //     return $this->belongsToMany(Service::class, BranchService::class, 'branch_id', 'service_id')->distinct();
    // }

    // public function serviceCategories(): BelongsToMany
    // {
    //     return $this->belongsToMany(ServiceCategory::class, BranchService::class, 'branch_id', 'service_category_id')->distinct();
    // }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->singleFile();
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'branch_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'branch_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'branch_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id', 'id');
    }

    // public function branchProducts()
    // {
    //     return $this->belongsToMany(Product::class, BranchProduct::class, 'branch_id', 'product_id')->distinct();
    // }

    // public function scopeFilterByLocation($query, $request)
    // {
    //     return $query->when(
    //         $request->filled('country') || $request->filled('state') || $request->filled('city'),
    //         function ($q) use ($request) {
    //             $q->whereHas('address', function ($subQuery) use ($request) {
    //                 $subQuery->where(function ($q) use ($request) {
    //                     if ($request->filled('country')) {
    //                         $q->where('country_id', $request->country);
    //                     }
    //                     if ($request->filled('state')) {
    //                         $q->where('state_id', $request->state);
    //                     }
    //                     if ($request->filled('city')) {
    //                         $q->where('city_id', $request->city);
    //                     }
    //                 });
    //             });
    //         }
    //     );
    // }
}

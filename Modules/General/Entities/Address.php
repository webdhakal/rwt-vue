<?php

namespace Modules\General\Entities;

use Illuminate\Support\Str;
use App\Base\BaseModel as Model;

class Address extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'addressable_id',
        'addressable_type',
        'is_primary',
        'name',
        'first_name',
        'last_name',
        'phone',
        'email',
        'timezone',
        'address_line1',
        'address_line2',
        'landmark',
        'same_as_shipping',
        // 'city',
        // 'state',
        // 'country',
        'city_id',
        'state_id',
        'country_id',
        'postal_code',
        'latitude',
        'longitude',
        'custom_fields'
    ];

    protected $casts = [
        'is_primary'       => 'boolean',
        'same_as_shipping' => 'boolean'
    ];

    protected $with = ['country', 'city', 'state'];

    protected $appends = ['full_address'];

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }

    public function getCityNameAttribute()
    {
        // Check if city_id is numeric (integer)
        if (is_numeric($this->city_id)) {
            // Try to get the related city name
            return $this->city?->name;
        }

        // If city_id is not numeric, just return the value itself
        return $this->city_id;
    }

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'id');
    }

    public function getAddressAttribute()
    {
        return implode(', ', array_filter([
            $this->address_line1,
            $this->landmark,
            $this->city?->name,
            trim(join(' ', [$this->state?->name, $this->postal_code])),
            $this->country?->name
        ], fn($v) => filled($v)));
    }

    public function scopeShippingAddress($query)
    {
        return $query
            ->where('is_primary', false)
            ->whereJsonContains('custom_fields', ['is_shipping' => true, 'default' => true]);
    }

    // public function scopeBillingAddress($query)
    // {
    //     return $query
    //         ->where('is_primary', false)
    //         ->whereJsonContains('custom_fields', ['is_billing' => true, 'default' => true]);
    // }
    public function scopeBillingAddress($query)
    {
        return $query->where('same_as_shipping', true);
    }

    public function getFullAddressAttribute()
    {
        return implode(', ', array_filter([
            $this->address_line1,
            $this->city?->name,
            // $this->landmark,
            trim(join(' ', [$this->state?->name, $this->postal_code])),
            $this->country?->name
        ], fn($v) => filled($v)));
    }

    public function addressable()
    {
        return $this->morphTo();
    }
}

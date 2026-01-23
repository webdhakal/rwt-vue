<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Modules\General\Entities\City;
use Modules\General\Entities\State;

class ShippingCharge extends Model
{
    protected $fillable = [
        // 'shipping_class_id',
        'state_id',
        // 'city_id',
        'postal_code',
        'charge',
        'tax_charge'
    ];

    protected $casts = [
        'charge'     => 'double:2',
        'tax_charge' => 'double:2'
    ];

    protected static $hasRelations = [
        'class',
        'state',
        'city'
    ];

    // protected static array $filterableColumns = [
    //     'city',
    //     'state',
    //     'postal_code'
    // ];

    // protected static array $columnMappings    = [
    //     'city' => [
    //         'city.id'
    //     ],
    //     'state' => [
    //         'state.id'
    //     ]
    // ];

    // protected $with = ['state'];

    protected static array $searchableColumns = [];

    public function class()
    {
        return $this->belongsTo(ShippingClass::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function scopeWherePostalCode($query, int $postalCode)
    {
        return $query->where(function ($q) use ($postalCode) {
            $q->whereRaw("
            CASE
                WHEN postal_code LIKE '%-%'
                    THEN
                        CAST(SUBSTRING_INDEX(postal_code, '-', 1) AS UNSIGNED) <= ?
                        AND
                        CAST(SUBSTRING_INDEX(postal_code, '-', -1) AS UNSIGNED) >= ?
                ELSE
                    CAST(postal_code AS UNSIGNED) = ?
            END
        ", [$postalCode, $postalCode, $postalCode]);
        });
    }
}

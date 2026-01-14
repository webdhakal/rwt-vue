<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Modules\General\Entities\City;
use Modules\General\Entities\State;

class ShippingCharge extends Model
{
    protected $fillable = [
        'shipping_class_id',
        'state_id',
        'city_id',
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

    protected static array $filterableColumns = [
        'city',
        'state'
    ];

    protected static array $columnMappings    = [
        'city' => [
            'city.id'
        ],
        'state' => [
            'state.id'
        ]
    ];

    protected $with = ['state'];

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
}

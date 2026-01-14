<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;


class DeliveryMan extends Model
{


    protected $table = 'delivery_mans';

    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'gender',
        'status',
        'verify_token',
        'email_verified',
        'vehicle_type_id',
        'addable_id',
        'addable_type',
        'updateable_id',
        'updateable_type',
        'custom_fields'
    ];

    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class);
    }
}

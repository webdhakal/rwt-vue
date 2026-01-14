<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class PaymentGateway extends Model
{
    protected $slug = false;

    protected $fillable = ['name', 'status', 'settings'];

    protected $casts = [
        'status'   => 'boolean',
        'settings' => 'array'
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->singleFile();
    }
}

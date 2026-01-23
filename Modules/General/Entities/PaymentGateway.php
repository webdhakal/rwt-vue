<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;

class PaymentGateway extends Model
{
    protected $fillable = ['name', 'status', 'settings'];

    protected $casts = [
        'status'   => 'boolean',
        'settings' => 'encrypted:array',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->singleFile();
    }
}

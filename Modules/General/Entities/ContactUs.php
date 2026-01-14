<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class ContactUs extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'email',
        'subject',
        'phone',
        'message',
    ];
}

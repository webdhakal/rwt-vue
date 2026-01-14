<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;

class Admin extends Model
{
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
        'fcm_token',
        'otp',
        'auto_upload_mode',
        'auto_sms_mode',
        'custom_fields'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];
}

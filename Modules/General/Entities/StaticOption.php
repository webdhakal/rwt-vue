<?php

namespace Modules\General\Entities;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Base\BaseModel as Model;

class StaticOption extends Model
{
    protected static $filters = [];
    protected static $hasRelations = [];

    protected $fillable = [
        'option_name',
        'option_value',
        'option_setting',
        'status'
    ];

    protected $casts = [
        'option_setting' => 'array',
        'status'         => 'boolean',
    ];

    public function getOptionValueAttribute($value)
    {
        if (is_numeric($value)) {
            return strpos($value, '.') !== false ? (float) $value : (int) $value;
        }

        return $value;
    }

    public static function getAdminEmails(): array
    {
        $adminEmails = get_static_option('admin_emails', config('mail.admin_emails'));
        return is_array($adminEmails) ? array_filter($adminEmails) : [];
    }
}

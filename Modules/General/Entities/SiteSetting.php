<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use Modules\Admin\Entities\Branch;

class SiteSetting extends Model
{
    protected static $filters = [];
    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = ['branch'];

    protected $with = ['address'];

    protected $fillable = [
        'site_name',
        'email',
        'phone',
        'slogan',
        'tax_rate',
        'maintenance_mode',
        'social_links',
        'custom_fields',
        'branch_id',
    ];

    protected $casts = [
        'maintenance_mode'  => 'boolean',
        'email'             => 'array',
        'phone'             => 'array',
        'social_links'      => 'array',
        'custom_fields'     => 'array',
    ];

    public function scopeAdmin()
    {
        return $this->whereNull('branch_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function address()
    {
        return $this->morphOne(Address::class, 'addressable');
    }

    public function meta()
    {
        return $this->morphOne(Meta::class, 'metaable');
    }

    public static function getAdminEmails(): array
    {
        return ['web.dhakal@gmail.com'];
        // // site setting without branch is an admin site setting
        // $setting = self::whereNull('branch_id')->first();

        // if (!$setting || !isset($setting->email['primary'])) {
        //     return [];
        // }

        // $adminEmails = $setting->email['primary'];
        // return is_array($adminEmails) ? array_filter($adminEmails) : [$adminEmails];
    }
}

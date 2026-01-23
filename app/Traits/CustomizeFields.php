<?php

namespace App\Traits;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Admin\Entities\Vendor;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait CustomizeFields
{
    public static function bootCustomizeFields()
    {
        static::retrieved(function ($model) {
            if ($model instanceof Media) {
                $model->incrementing = true;
            } else {
                $model->incrementing = false;
            }
        });

        static::deleting(function ($model) {
            $model->incrementing = false;
        });
    }

    // public function getKeyName()
    // {
    //     return 'id'; // Keep Eloquent relationships (like media) using integer ID
    // }

    // public function getRouteKeyName()
    // {
    //     return 'uuid'; // Use UUID for route binding
    // }

    // Override date serialization
    public function serializeDate(\DateTimeInterface $date): string
    {
        return humanize_date($date);
    }

    public function getCreatedAtAttribute($value)
    {
        return humanize_date($value);
    }

    // public function getStatusAttribute($value): string
    // {
    //     return (string) $value;
    // }

    // public function setStatusAttribute($value): void
    // {
    //     dd($this->attributes['status']);
    //     $this->attributes['status'] = match (true) {
    //         is_bool($value) => $value,
    //         is_numeric($value) => (bool) $value,
    //         is_string($value) => in_array(strtolower($value), ['active', 'enabled'], true),
    //         default => false,
    //     };
    // }

    public function getUpdatedAtAttribute($value)
    {
        return humanize_date($value);
    }

    public function getFullNameAttribute(): string
    {
        if (!empty($this->name)) {
            return $this->name;
        }

        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name
        ])));
    }

    public function getInitialsAttribute()
    {
        $base = $this->name
            ?? trim(collect([
                $this->first_name,
                $this->middle_name,
                $this->last_name,
            ])->filter()->implode(' '))
            ?: $this->fullname;

        if (empty($base)) {
            return null;
        }

        return Str::limit(
            collect(explode(' ', $base))
                ->filter()
                ->map(fn($word) => Str::upper(Str::substr($word, 0, 1)))
                ->implode(''),
            4,
            '' // no ellipsis
        );
    }
}

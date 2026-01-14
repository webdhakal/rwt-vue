<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait HasSlugAndUuid
{
    public static function bootHasSlugAndUuid()
    {
        static::creating(function ($model) {
            $model->uuid ??= (string) Str::uuid();

            if (!in_array('slug', $model->getFillable())) {
                return;
            }

            if (request()->has('slug')) {
                $model->slug = request()->slug;
            } else {
                $slugSource = $model->name ?? $model->title ?? null;

                if (!empty($slugSource)) {
                    $model->slug = static::generateUniqueSlug($model, $slugSource);
                }
            }
        });

        static::updating(function ($model) {
            if (!in_array('slug', $model->getFillable())) {
                return;
            }

            if (request()->has('slug')) {
                $model->slug = request()->slug;
            }
        });
    }

    protected static function generateUniqueSlug($model, $source)
    {
        $slug = Str::slug($source);

        if ($model->slug === $slug) {
            return $model->slug;
        }

        return $slug;

        // $count = $model->where('slug', 'LIKE', "{$slug}%")->count();

        // return $count ? "{$slug}-" . ($count + 1) : $slug;
    }
}

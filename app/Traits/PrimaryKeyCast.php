<?php

namespace App\Traits;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

trait PrimaryKeyCast
{
    public static function bootPrimaryKeyCast()
    {
        static::creating(function ($model) {
            if ($model->usesUuid()) {
                $model->mergeCasts([$model->getKeyName() => 'string']);

                $keyName = $model->getKeyName();
                if (empty($model->{$keyName})) {
                    $model->{$keyName} = (string) Str::uuid();
                }
            } else {
                $model->mergeCasts([$model->getKeyName() => 'integer']);
            }
        });

        static::retrieved(function ($model) {
            $model->mergeCasts([
                $model->getKeyName() => $model->usesUuid() ? 'string' : 'integer',
            ]);
        });
    }

    public function getKeyName()
    {
        return $this->usesUuid() ? 'uuid' : 'id';
    }

    public function getKeyType()
    {
        return $this->usesUuid() ? 'string' : 'int';
    }

    public function getIncrementing()
    {
        return !$this->usesUuid();
    }

    protected function usesUuid(): bool
    {
        // Exclude Spatie Media model
        if ($this instanceof \Spatie\MediaLibrary\MediaCollections\Models\Media) {
            return false;
        }

        // Customize this logic to determine when to use UUID
        return Route::is('admin.*');
    }
}

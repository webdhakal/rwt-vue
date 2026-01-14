<?php

namespace Modules\Admin\Traits;

use Spatie\Permission\Traits\HasRoles;

trait HandleRolePermission
{
    use HasRoles;

    public static function bootHandleRolePermission(): void
    {
        static::saving(function ($model) {
            $model->handleRolesPermissions();
        });
    }

    public function handleRolesPermissions(): void
    {
        if (isset($this->role)) {
            $this->syncRoles($this->role); // single role or array
        }

        if (isset($this->permissions)) {
            $this->syncPermissions($this->permissions); // single permission or array
        }
    }
}

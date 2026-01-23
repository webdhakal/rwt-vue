<?php

namespace Modules\Admin\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Enums\UserRoleEnum;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    public function run(): void
    {
        $roles = UserRoleEnum::cases();

        foreach ($roles as $roleName) {
            $guard = match ($roleName) {
                // UserRoleEnum::COMPANY => 'vendor',
                default => 'web',
            };

            $role = Role::create([
                'name'       => $roleName,
                'guard_name' => $guard
            ]);

            // Permission::all()->each(function ($permission) use ($role) {
            //     $role->givePermissionTo($permission);
            // });
        }
    }
}

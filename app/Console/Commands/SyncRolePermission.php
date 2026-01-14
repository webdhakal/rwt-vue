<?php

namespace App\Console\Commands;

use App\Enums\UserRoleEnum;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\Admin\Entities\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SyncRolePermission extends Command
{
    protected $signature = 'sync:permissions {--fresh : Truncate and refresh all roles and permissions}';

    protected $description = 'Sync roles and permissions for all models in app/Models and Modules/*/Entities';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->truncateRolesAndPermissions();
            $this->info('Existing roles and permissions truncated.');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $models = array_merge($this->getAppModels(), $this->getModuleModels());
        $defaultPermissions = $this->getDefaultPermissions();
        $modelPermissions = $this->generatePermissionsForModels($models);

        $allPermissions = $defaultPermissions->merge($modelPermissions)->unique();

        $this->createRolesAndAssignPermissions($allPermissions);

        return Command::SUCCESS;
    }

    protected function getAppModels(): array
    {
        $models = [];
        $modelPath = app_path('Models');

        if (File::exists($modelPath)) {
            foreach (File::files($modelPath) as $file) {
                if ($file->getExtension() === 'php') {
                    $models[] = [
                        'name' => $file->getFilenameWithoutExtension(),
                        'module' => null,
                    ];
                }
            }
        }

        return $models;
    }

    protected function getModuleModels(): array
    {
        $modulesPath = base_path('Modules');
        $models = [];

        if (!File::exists($modulesPath)) {
            return $models;
        }

        foreach (File::directories($modulesPath) as $moduleDir) {
            // $moduleName = basename($moduleDir);
            $entityPath = $moduleDir . '/Entities';

            if (!File::exists($entityPath)) {
                continue;
            }

            foreach (File::files($entityPath) as $file) {
                if ($file->getExtension() === 'php') {
                    $models[] = [
                        'name'       => $file->getFilenameWithoutExtension(),
                    ];
                }
            }
        }

        return $models;
    }

    protected function getDefaultPermissions(): \Illuminate\Support\Collection
    {
        return collect([]);
    }

    protected function generatePermissionsForModels(array $models): \Illuminate\Support\Collection
    {
        $permissions = collect();

        // Count total number of permissions to create
        $totalPermissions = count($models) * 7; // 7 actions per model
        $this->output->progressStart($totalPermissions);

        foreach ($models as $modelData) {
            $modelName  = $modelData['name'];
            $base       = Str::snake(Str::pluralStudly($modelName));

            foreach (['view', 'create', 'update', 'delete', 'bulk_delete', 'restore', 'force_delete'] as $action) {
                $permissionName = "{$action}_{$base}";

                Permission::updateOrCreate(
                    ['name' => $permissionName]
                );

                $permissions->push($permissionName);

                // advance progress bar by 1 for each permission
                $this->output->progressAdvance();
            }
        }

        $this->output->progressFinish();
        $this->info('All permissions created successfully!');

        return $permissions;
    }

    protected function createRolesAndAssignPermissions(\Illuminate\Support\Collection $permissions): void
    {
        $roles = collect(UserRoleEnum::cases())->pluck('value');

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->info('All roles processed successfully!');
    }

    protected function truncateRolesAndPermissions(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('model_has_permissions')->truncate();
        // DB::table('model_has_roles')->truncate();
        DB::table('role_has_permissions')->truncate();
        Permission::truncate();
        Role::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
}

<?php

namespace Modules\Admin\Database\Seeders;

use App\Enums\UserRoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Admin\Entities\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('users')->truncate();
        Schema::enableForeignKeyConstraints();

        $users = [
            [
                'uuid'       => Str::uuid(),
                'name'       => 'Medisafe Supply',
                'email'      => 'medisafesupply@gmail.com',
                'phone'      => '9800000010',
                'first_name' => 'Medisafe',
                'username'   => 'medisafe',
                'last_name'  => 'Supply',
                'role'       => UserRoleEnum::SUPERADMIN->value,
            ],
            [
                'uuid'       => Str::uuid(),
                'name'       => 'Admin',
                'email'      => 'admin@gmail.com',
                'phone'      => '9800000010',
                'first_name' => 'Admin',
                'username'   => 'admin',
                'last_name'  => 'Admin',
                'role'       => UserRoleEnum::SUPERADMIN->value,
            ]
        ];

        foreach ($users as $data) {
            $user = User::create(array_merge([
                'password'          => Hash::make('password123'),
                'email_verified_at' => now(),
            ], array_diff_key($data, array_flip(['role']))));

            $user->assignRole($data['role']);
        }
    }
}

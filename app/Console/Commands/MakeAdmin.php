<?php

namespace App\Console\Commands;

use App\Enums\UserStatusEnum;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Modules\Admin\Entities\User;
use Spatie\Permission\Models\Role;

class MakeAdmin extends Command
{
    protected $signature = 'make:admin';

    protected $description = 'Create a new admin user and assign roles';

    public function handle(): void
    {
        // Animate name input
        $name = $this->ask('Enter the first name of the user', 'Admin');

        // Animated email input with suggestion
        $email = $this->anticipate('Enter the email address', ['admin@gmail.com', 'admin@example.com'], 'admin@gmail.com');

        // Secure password input
        $password = $this->secret('Enter the password for the user (input hidden)');

        if (User::where('email', $email)->exists()) {
            $this->error("User with email {$email} already exists.");
            return;
        }

        // Fetch available roles
        $availableRoles = Role::pluck('name')->toArray();

        if (empty($availableRoles)) {
            $this->error('No roles are available. Create roles before running this command.');
            return;
        }

        // Allow user to select multiple roles
        $roles = $this->choice(
            'Select roles to assign (use arrows + space to select, enter to confirm):',
            $availableRoles,
            multiple: true
        );

        // Create the user
        $user = User::create([
            'uuid'       => Str::uuid(),
            'first_name' => $name,
            'last_name'  => null,
            'email'      => $email,
            'password'   => $password ? Hash::make($password) : Hash::make('Nepal@123'),
            'status'     => UserStatusEnum::APPROVED->value,
        ]);

        // Assign roles
        $user->assignRole($roles);

        $this->info("✅ Admin user {$name} created with email: {$email}");
        $this->info("🔐 Assigned Roles: " . implode(', ', $roles));
    }
}

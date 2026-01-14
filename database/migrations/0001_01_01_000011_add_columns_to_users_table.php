<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\General\Enums\UserStatusEnum;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Drop UNIQUE index from email
            $table->dropUnique(['email']);

            // Columns update
            $table->uuid('uuid')->unique()->after('id');
            $table->string('name')->nullable()->change();
            $table->string('email')->index()->change();
            $table->string('password')->nullable()->change();

            // After name
            $table->after('name', function (Blueprint $table) {
                $table->string('first_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('username')->nullable();
                $table->string('phone')->nullable();
                $table->string('status', 20)->default(UserStatusEnum::PENDING->value);
                $table->boolean('is_active')->default(true);
            });

            // After remember_token
            $table->after('remember_token', function (Blueprint $table) {
                $table->text('fcm_token')->nullable();
                $table->string('otp')->nullable();
                $table->timestamp('otp_expires_at')->nullable();
                $table->json('custom_fields')->nullable();
            });

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Restore unique email
            $table->unique('email');

            $table->dropColumn([
                'uuid',
                'first_name',
                'last_name',
                'username',
                'phone',
                'status',
                'is_active',
                'fcm_token',
                'otp',
                'otp_expires_at',
                'custom_fields',
                'deleted_at',
            ]);

            $table->string('name')->change();
            $table->string('password')->change();
        });
    }
};

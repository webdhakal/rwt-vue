<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\General\Enums\InviteModeEnum;
use Modules\General\Enums\StatusStringEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->json('receivers')->nullable();
            // $table->foreignId('receiver_id')->constrained('users')->onDelete('cascade');
            $table->string('mode')->default(InviteModeEnum::TEAM->value);  // type of invite (e.g., 'team', 'project')
            $table->string('token')->unique();                              // secure invitation token
            $table->nullableMorphs('invitable');
            $table->timestamp('accepted_at')->nullable();
            $table->string('status')->default(StatusStringEnum::PENDING->value);
            $table->timestamps();
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};

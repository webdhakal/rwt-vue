<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->index();
            $table->string('site_name')->default('Futsal');
            $table->json('email')->nullable();
            $table->json('phone')->nullable();
            $table->longText('slogan')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete()->cascadeOnUpdate();
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->boolean('maintenance_mode')->default(false);
            $table->json('social_links')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};

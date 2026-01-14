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
        Schema::disableForeignKeyConstraints();

        Schema::create('grounds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index(); // Unique identifier for API or external referencing
            $table->string('name'); // Ground name (e.g., "Main Stadium")
            $table->string('sport_type')->index(); // Sport type (e.g., "football", "cricket", "futsal", "volleyball", "basketball")
            $table->text('description')->nullable(); // Optional description of the ground
            $table->longText('terms_conditions')->nullable();
            $table->float('length')->nullable(); // Ground length in meters (e.g., 105m for football)
            $table->float('width')->nullable(); // Ground width in meters (e.g., 68m for football)
            $table->string('surface_type'); // Surface type (e.g., "natural grass", "artificial turf", "hardwood", "sand")
            $table->integer('capacity')->nullable(); // Spectator or player capacity
            $table->boolean('is_indoor')->default(false); // Indoor or outdoor ground
            $table->json('custom_fields')->nullable(); // JSON for sport-specific configs (e.g., goalpost size, hoop height)
            $table->boolean('is_available')->default(true); // Availability status
            $table->string('status')->default('active'); // Ground status (e.g., "active", "under_maintenance")
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grounds');
    }
};

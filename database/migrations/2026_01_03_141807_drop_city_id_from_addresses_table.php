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

        Schema::table('addresses', function (Blueprint $table) {
            // Drop foreign key (Laravel auto-names it)
            $table->dropForeign(['city_id']);

            // Change column type to string
            $table->string('city_id')->nullable()->change();
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            // Revert back to foreignId
            $table->foreignId('city_id')
                ->nullable()
                ->constrained('cities')
                ->cascadeOnDelete()
                ->change();
        });
    }
};

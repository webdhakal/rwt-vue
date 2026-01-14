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
        Schema::create('currency_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('rate', 18, 8);
            $table->foreignId('base_currency')->nullable()->constrained('currencies')->nullOnDelete();
            $table->foreignId('target_currency')->nullable()->constrained('currencies')->nullOnDelete();
            $table->index(['base_currency', 'target_currency']);
            $table->timestamps();
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currency_rates');
    }
};

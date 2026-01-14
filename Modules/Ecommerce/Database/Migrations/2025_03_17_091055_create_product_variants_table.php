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

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->decimal('cost_price', 10, 2)->default(0.00);
            $table->decimal('price', 10, 2)->default(0.00);
            $table->decimal('base_price', 10, 2)->default(0.00);
            $table->decimal('cost_per_item', 10, 2)->default(0.00);
            $table->decimal('previous_price', 10, 2)->default(0.00);
            $table->decimal('unit_weight', 10, 2)->default(0.00);
            $table->boolean('status')->default(true);
            $table->boolean('is_backorder')->default(true);
            $table->integer('stock')->default(0);
            $table->string('sku_suffix')->nullable();
            $table->timestamps();
        });
    }

    // products, variants, productvariant
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Enums\ProductBadgeEnum;
use Modules\Ecommerce\Enums\ProductStatusEnum;
use Modules\General\Enums\StatusEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('code')->unique();
            $table->string('sku')->nullable();
            $table->boolean('has_variant')->default(false);
            $table->string('status')->default(ProductStatusEnum::DRAFT->value);
            $table->nullableMorphs('addedable');
            $table->foreignId('badge_id')->nullable()->constrained('badges')->nullOnDelete();
            $table->boolean('is_featured')->default(true);
            $table->boolean('is_published')->default(true);
            $table->text('summary')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->json('specifications')->nullable();
            $table->json('features')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    // products, variants, productvariant
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

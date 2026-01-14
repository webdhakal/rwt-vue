<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\General\Enums\WalletRecurringTypeEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->morphs('holder');
            $table->string('name')->default('default');
            $table->decimal('balance', 20, 2)->default(0);
            $table->string('recurring_type')->default(WalletRecurringTypeEnum::MONTHLY);
            $table->tinyInteger('status')->default(false);
            $table->string('currency', 3)->default('USD');
            $table->timestamp('start_date')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['holder_type', 'holder_id', 'name']);
            $table->index('balance');
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};

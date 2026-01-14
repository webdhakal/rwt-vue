<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\General\Enums\LoyaltyTransactionTypeEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->morphs('loyaltyable');
            $table->decimal('amount_spent', 10, 2)->default(0.00);
            $table->decimal('points', 10, 2)->default(0.00);
            $table->string('type')->default(LoyaltyTransactionTypeEnum::EARN->value);
            $table->nullableMorphs('referenceable');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
    }
};

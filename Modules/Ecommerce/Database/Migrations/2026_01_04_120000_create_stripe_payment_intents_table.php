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
        Schema::create('stripe_payment_intents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();

            // Stripe IDs
            $table->string('payment_intent_id')->unique()->index();
            $table->string('customer_id')->nullable()->index();

            // Order reference
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();

            // Payment details
            $table->decimal('amount', 12, 2); // Amount in lowest currency unit (cents for USD)
            $table->string('currency', 3)->default('usd');

            // Status tracking
            $table->string('status'); // requires_payment_method, requires_confirmation, requires_action, processing, succeeded, canceled
            $table->string('client_secret')->unique();

            // Tracking
            $table->string('idempotency_key')->unique()->nullable(); // For idempotency
            $table->json('metadata')->nullable();

            // Webhook confirmation
            $table->string('charge_id')->nullable()->index(); // Stripe Charge ID when succeeded
            $table->boolean('webhook_confirmed')->default(false);
            $table->timestamp('webhook_confirmed_at')->nullable();

            // Failure tracking
            $table->text('last_error_message')->nullable();
            $table->json('last_error_details')->nullable();

            // Retry mechanism
            $table->unsignedInteger('retry_count')->default(0);
            $table->timestamp('last_retry_at')->nullable();

            // Full response storage
            $table->json('stripe_response')->nullable();

            $table->timestamps();

            // Indexes for querying
            $table->index('status');
            $table->index(['order_id', 'status']);
            $table->index('webhook_confirmed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_payment_intents');
    }
};

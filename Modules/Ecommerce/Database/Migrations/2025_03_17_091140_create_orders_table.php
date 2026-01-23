<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Enums\DeliveryMethodEnum;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\Ecommerce\Enums\PaymentMethodEnum;
use Modules\Ecommerce\Enums\ShippingTypeEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('order_code')->unique();
            $table->string('invoice_number')->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->nullableMorphs('orderable');
            $table->decimal('tax_amount', 10, 2)->nullable();
            $table->decimal('sub_total', 10, 2)->nullable();
            $table->decimal('grand_total', 10, 2)->nullable();
            $table->string('payment_method')->default(PaymentMethodEnum::CREDIT->value);
            $table->string('payment_status')->nullable();
            $table->string('status')->default(OrderStatusEnum::PENDING->value);
            $table->longText('notes')->nullable();
            $table->decimal('shipping_amount', 10, 2)->nullable();
            $table->string('shipping_type')->default(ShippingTypeEnum::FLAT_RATE->value);
            $table->double('pre_paid', 15, 2)->default(0);
            $table->string('source')->default('system');
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->double('rider_commission')->default(0);
            $table->double('staff_commission')->default(0);
            $table->nullableMorphs('deliverable');
            $table->string('delivery_method')->default(DeliveryMethodEnum::DELIVER_ASAP->value);
            $table->boolean('from_cart')->default(0);
            $table->timestamp('dispatch_time')->nullable();
            $table->json('gateway_response')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

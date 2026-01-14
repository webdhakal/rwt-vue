<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->morphs('refundable');
            $table->decimal('amount', 10, 2)->default(0.00);
            $table->integer('quantity');
            $table->foreignId('refund_reason_id')->nullable()->constrained('refund_reasons')->nullOnDelete();
            $table->text('other_reason')->nullable();
        });
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
    }
};

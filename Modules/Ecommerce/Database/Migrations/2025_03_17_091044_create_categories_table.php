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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string("name");
            $table->uuid('uuid')->unique();
            $table->string("slug")->unique();
            $table->foreignId("parent_id")->nullable()->constrained('categories')->nullOnDelete();
            $table->boolean("is_parent")->default(false);
            $table->string("type")->default('product');
            $table->boolean("status")->default(1);
            $table->integer("order")->default(0);
            $table->text("description")->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};

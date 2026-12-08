<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained();
            $table->foreignId('category_id')->nullable()->constrained();
            $table->string('sku');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('weight_grams')->default(500);
            $table->integer('stock')->default(0);
            $table->timestamps();
            $table->unique(['shop_id', 'sku']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('products');
    }
};

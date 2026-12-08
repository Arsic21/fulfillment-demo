<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('webhook_calls', function (Blueprint $table) {
            $table->id();
            $table->string('platform');                     // shopify | woocommerce
            $table->string('shop_domain');
            $table->string('topic')->nullable();
            $table->string('delivery_id');
            $table->json('payload');
            $table->string('status')->default('pending');   // pending | processed | failed
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'delivery_id']);    // isti webhook dvaput = jedan red
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('webhook_calls');
    }
};

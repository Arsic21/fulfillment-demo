<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('platform');                     // shopify | woocommerce | wix | manual
            $table->string('domain')->unique();             // alpha-demo.myshopify.com
            $table->text('api_key')->nullable();            // Shopify token, Woo consumer key, Wix API ključ
            $table->text('api_secret')->nullable();         // Woo consumer secret
            $table->text('webhook_secret')->nullable();     // Woo: secret webhook-a
            $table->string('external_site_id')->nullable(); // Wix: wix-site-id
            $table->string('vat_number')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('shops');
    }
};

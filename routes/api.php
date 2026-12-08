<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\VerifyShopifyHmac;
use App\Http\Middleware\VerifyWooSignature;
use App\Http\Controllers\CourierSoapController;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['api.key', 'throttle:60,1'])->prefix('v1')->group(function () {
    Route::get('/orders', [OrderApiController::class, 'index']);
    Route::post('/orders', [OrderApiController::class, 'store']);
});

Route::post('/webhooks/shopify', WebhookController::class)
    ->defaults('platform', 'shopify')
    ->middleware(VerifyShopifyHmac::class);

Route::post('/webhooks/woocommerce', WebhookController::class)
    ->defaults('platform', 'woocommerce')
    ->middleware(VerifyWooSignature::class);

Route::post('/soap/courier', CourierSoapController::class);

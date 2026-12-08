<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookCallController;
use App\Http\Controllers\ProductController;   // gore, uz ostale use

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::post('/products/import-slow', [ProductController::class, 'importSlow'])->name('products.import-slow');
Route::post('/products/import', [ProductController::class, 'import'])->name('products.import');
Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
Route::post('/orders/{order}/ship', [OrderController::class, 'ship'])->name('orders.ship');

Route::get('/webhooks', [WebhookCallController::class, 'index'])->name('webhooks.index');
Route::post('/webhooks/{call}/replay', [WebhookCallController::class, 'replay'])->name('webhooks.replay');
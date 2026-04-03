<?php

use Illuminate\Support\Facades\Route;
use Dropi\Laravel\Http\Controllers\WebhookController;
use Dropi\Laravel\Http\Controllers\AdminController;

// Webhook público (sin auth)
Route::post(
    config('dropi.webhook.route', 'webhooks/dropi'), 
    [WebhookController::class, 'handle']
)->name('dropi.webhook');

// Rutas de admin (proteger según tu app)
Route::prefix('admin/dropi')->name('dropi.')->group(function () {
    
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->name('dashboard');
    
    Route::post('/sync', [AdminController::class, 'syncProducts'])
        ->name('sync');
    
    Route::get('/orders', [AdminController::class, 'getOrders'])
        ->name('orders.index');
    
    Route::get('/products', [AdminController::class, 'getProducts'])
        ->name('products.index');
    
    Route::post('/products/{id}/import', [AdminController::class, 'importProduct'])
        ->name('products.import');
    
    Route::get('/orders/{order}/tracking', [AdminController::class, 'getTracking'])
        ->name('orders.tracking');
    
    Route::post('/orders/{order}/cancel', [AdminController::class, 'cancelOrder'])
        ->name('orders.cancel');
    
    Route::post('/orders/{order}/retry', [AdminController::class, 'retryOrder'])
        ->name('orders.retry');
});
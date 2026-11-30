<?php

use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\ProductImageController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::catalog')->name('home');

Route::livewire('stores/create', 'pages::store-create')
    ->middleware('auth')
    ->name('stores.create');
Route::livewire('stores/{store}', 'pages::store-show')->name('stores.show');

Route::get('products/{product}/image', ProductImageController::class)->name('products.image');
Route::livewire('products/{product}', 'pages::product-show')->name('products.show');

Route::middleware('auth')->group(function () {
    Route::livewire('cart', 'pages::cart')->name('cart');
    Route::livewire('checkout', 'pages::checkout')->name('checkout');
    Route::livewire('orders', 'pages::order-index')->name('orders.index');
    Route::livewire('orders/{payment}', 'pages::order-show')->name('orders.show');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::livewire('/', 'pages::admin.products')->name('admin.products');
    Route::livewire('orders', 'pages::admin.orders')->name('admin.orders');
});

Route::post('payments/midtrans/notification', MidtransNotificationController::class)
    ->name('payments.midtrans.notification');

require __DIR__.'/settings.php';

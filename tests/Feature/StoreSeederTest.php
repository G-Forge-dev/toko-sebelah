<?php

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('the database seeder is idempotent and distributes products across stores', function () {
    $this->seed(DatabaseSeeder::class);

    $counts = [
        User::query()->count(),
        Store::query()->count(),
        Product::query()->count(),
        Payment::query()->count(),
        Order::query()->count(),
        CartItem::query()->count(),
    ];

    $this->seed(DatabaseSeeder::class);

    expect([
        User::query()->count(),
        Store::query()->count(),
        Product::query()->count(),
        Payment::query()->count(),
        Order::query()->count(),
        CartItem::query()->count(),
    ])->toBe($counts)
        ->and(Store::query()->count())->toBe(2)
        ->and(Product::query()->count())->toBe(8)
        ->and(Product::query()->whereNull('store_id')->count())->toBe(0)
        ->and(Store::query()->has('products')->count())->toBe(2)
        ->and(Payment::query()->count())->toBe(2)
        ->and(Order::query()->count())->toBe(4)
        ->and(Payment::query()->has('orders', '>=', 2)->count())->toBe(2)
        ->and(Order::query()->whereNull('payment_id')->count())->toBe(0);

    $seller = User::query()->where('email', 'seller@tokosebelah.test')->sole();

    expect($seller->email_verified_at)->not->toBeNull()
        ->and($seller->store)->not->toBeNull();
});

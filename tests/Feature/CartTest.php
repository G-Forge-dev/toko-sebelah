<?php

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

test('adding the same product twice increases its quantity instead of creating a new row', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    Livewire::actingAs($user)
        ->test('pages::product-show', ['product' => $product])
        ->call('addToCart')
        ->call('addToCart');

    expect(CartItem::query()->count())->toBe(1)
        ->and(CartItem::query()->sole()->qty)->toBe(2);
});

test('adding a product beyond the available stock is rejected', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock' => 1]);

    Livewire::actingAs($user)
        ->test('pages::product-show', ['product' => $product])
        ->call('addToCart')
        ->call('addToCart');

    expect(CartItem::query()->sole()->qty)->toBe(1);
});

test('guests are redirected to login when adding a product to the cart', function () {
    $product = Product::factory()->create(['stock' => 5]);

    Livewire::test('pages::product-show', ['product' => $product])
        ->call('addToCart')
        ->assertRedirect(route('login'));

    expect(CartItem::query()->count())->toBe(0);
});

test('guests are redirected to login when opening the cart', function () {
    $this->get(route('cart'))->assertRedirect(route('login'));
});

test('the cart page shows items and totals', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Kaos Uji', 'price' => 50000, 'stock' => 5]);
    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $product->id, 'qty' => 2]);

    $this->actingAs($user)
        ->get(route('cart'))
        ->assertOk()
        ->assertSee('Kaos Uji')
        ->assertSee('Rp 100.000');
});

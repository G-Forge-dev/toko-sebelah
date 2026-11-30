<?php

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\MidtransService;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Mockery\MockInterface;

function fillCheckout(Testable $component): Testable
{
    return $component
        ->set('receiver_name', 'Budi Santoso')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Merdeka No. 10, Bandung')
        ->set('city', 'Bandung')
        ->set('postal_code', '40111');
}

test('checkout creates one payment and one order per store', function () {
    $user = User::factory()->create();
    $storeA = Store::factory()->create();
    $storeB = Store::factory()->create();
    $productA = Product::factory()->for($storeA)->create(['price' => 50000, 'stock' => 5]);
    $productB = Product::factory()->for($storeB)->create(['price' => 30000, 'stock' => 5]);

    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $productA->id, 'qty' => 2]);
    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $productB->id, 'qty' => 1]);

    $this->mock(MidtransService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-token-123');
    });

    fillCheckout(Livewire::actingAs($user)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertDispatched('snap-token');

    $payment = Payment::query()->sole();

    expect($payment->status)->toBe('pending')
        ->and($payment->subtotal)->toBe(130000)
        ->and($payment->shipping_cost)->toBe(20000)
        ->and($payment->total)->toBe(150000)
        ->and($payment->orders)->toHaveCount(2)
        ->and($productA->fresh()->stock)->toBe(3)
        ->and($productB->fresh()->stock)->toBe(4)
        ->and($user->cartItems()->count())->toBe(0);

    $orderA = $payment->orders->firstWhere('store_id', $storeA->id);
    $orderB = $payment->orders->firstWhere('store_id', $storeB->id);

    expect($orderA)->not->toBeNull()
        ->and($orderA->subtotal)->toBe(100000)
        ->and($orderA->shipping_cost)->toBe(10000)
        ->and($orderA->total)->toBe(110000)
        ->and($orderA->items)->toHaveCount(1)
        ->and($orderA->items->first()->product_name)->toBe($productA->name)
        ->and($orderA->items->first()->price)->toBe(50000)
        ->and($orderA->items->first()->qty)->toBe(2)
        ->and($orderB)->not->toBeNull()
        ->and($orderB->subtotal)->toBe(30000)
        ->and($orderB->total)->toBe(40000)
        ->and($orderB->items->first()->product_name)->toBe($productB->name);

    expect($payment->total)->toBe($payment->orders->sum('total'));

    $productA->update(['price' => 99000]);

    expect($orderA->items->first()->fresh()->price)->toBe(50000);
});

test('checkout from a single store still creates one payment and one order', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create();
    $product = Product::factory()->for($store)->create(['price' => 50000, 'stock' => 5]);
    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $product->id, 'qty' => 2]);

    $this->mock(MidtransService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-token-123');
    });

    fillCheckout(Livewire::actingAs($user)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasNoErrors();

    $payment = Payment::query()->sole();

    expect($payment->subtotal)->toBe(100000)
        ->and($payment->shipping_cost)->toBe(10000)
        ->and($payment->total)->toBe(110000)
        ->and($payment->orders)->toHaveCount(1)
        ->and($payment->orders->first()->store_id)->toBe($store->id)
        ->and($payment->orders->first()->total)->toBe(110000);
});

test('checkout rolls back all stores when one product has insufficient stock', function () {
    $user = User::factory()->create();
    $availableProduct = Product::factory()->create(['stock' => 5]);
    $scarceProduct = Product::factory()->create(['stock' => 1]);

    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $availableProduct->id, 'qty' => 2]);
    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $scarceProduct->id, 'qty' => 2]);

    fillCheckout(Livewire::actingAs($user)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasErrors('cart');

    expect(Payment::query()->count())->toBe(0)
        ->and(Order::query()->count())->toBe(0)
        ->and($availableProduct->fresh()->stock)->toBe(5)
        ->and($scarceProduct->fresh()->stock)->toBe(1);

    $scarceCartItem = CartItem::query()->where('product_id', $scarceProduct->id)->sole();

    expect($scarceCartItem->qty)->toBe(1);
});

test('only one checkout succeeds when two users compete for the last item', function () {
    $product = Product::factory()->create(['stock' => 1]);
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    CartItem::factory()->create(['user_id' => $firstUser->id, 'product_id' => $product->id, 'qty' => 1]);
    CartItem::factory()->create(['user_id' => $secondUser->id, 'product_id' => $product->id, 'qty' => 1]);

    $this->mock(MidtransService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-token-123');
    });

    fillCheckout(Livewire::actingAs($firstUser)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasNoErrors();

    fillCheckout(Livewire::actingAs($secondUser)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasErrors('cart');

    expect(Payment::query()->count())->toBe(1)
        ->and(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(0)
        ->and(CartItem::query()->where('user_id', $secondUser->id)->count())->toBe(0);
});

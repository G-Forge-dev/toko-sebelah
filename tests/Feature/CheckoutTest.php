<?php

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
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

test('checkout creates an order with snapshots and clears the cart', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 50000, 'stock' => 5]);
    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $product->id, 'qty' => 2]);

    $this->mock(MidtransService::class, function (MockInterface $mock): void {
        $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-token-123');
    });

    fillCheckout(Livewire::actingAs($user)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasNoErrors()
        ->assertDispatched('snap-token');

    $order = Order::query()->sole();

    expect($order->status)->toBe('pending')
        ->and($order->subtotal)->toBe(100000)
        ->and($order->shipping_cost)->toBe(10000)
        ->and($order->total)->toBe(110000)
        ->and($product->fresh()->stock)->toBe(3)
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->product_name)->toBe($product->name)
        ->and($order->items->first()->price)->toBe(50000)
        ->and($order->items->first()->qty)->toBe(2)
        ->and($user->cartItems()->count())->toBe(0);

    $product->update(['price' => 99000]);

    expect($order->items->first()->fresh()->price)->toBe(50000);
});

test('checkout rolls back everything when one product has insufficient stock', function () {
    $user = User::factory()->create();
    $availableProduct = Product::factory()->create(['stock' => 5]);
    $scarceProduct = Product::factory()->create(['stock' => 1]);

    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $availableProduct->id, 'qty' => 2]);
    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $scarceProduct->id, 'qty' => 2]);

    fillCheckout(Livewire::actingAs($user)->test('pages::checkout'))
        ->call('placeOrder')
        ->assertHasErrors('cart');

    expect(Order::query()->count())->toBe(0)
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

    expect(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(0)
        ->and(CartItem::query()->where('user_id', $secondUser->id)->count())->toBe(0);
});

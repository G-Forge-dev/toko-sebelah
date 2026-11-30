<?php

use App\Models\Order;
use App\Models\User;
use Livewire\Livewire;

test('admin order status transitions follow the allowed sequence', function () {
    $admin = User::factory()->admin()->create();
    $pendingOrder = Order::factory()->create(['status' => 'pending']);
    $paidOrder = Order::factory()->paid()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('markShipped', $pendingOrder->id);

    expect($pendingOrder->fresh()->status)->toBe('pending');

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('markShipped', $paidOrder->id);

    expect($paidOrder->fresh()->status)->toBe('shipped');

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('markCompleted', $paidOrder->id);

    expect($paidOrder->fresh()->status)->toBe('completed');
});

test('admin order transitions are rejected when the order is not in the expected state', function () {
    $admin = User::factory()->admin()->create();
    $pendingOrder = Order::factory()->create(['status' => 'pending']);

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('markCompleted', $pendingOrder->id);

    expect($pendingOrder->fresh()->status)->toBe('pending');
});

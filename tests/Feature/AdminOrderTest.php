<?php

use App\Models\Order;
use App\Models\Payment;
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

test('fulfilling one store package does not change the other package', function () {
    $admin = User::factory()->admin()->create();
    $payment = Payment::factory()->paid()->create();
    $orderA = Order::factory()->for($payment)->create(['status' => 'paid']);
    $orderB = Order::factory()->for($payment)->create(['status' => 'paid']);

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('markShipped', $orderA->id);

    expect($orderA->fresh()->status)->toBe('shipped')
        ->and($orderB->fresh()->status)->toBe('paid');

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('markCompleted', $orderA->id);

    expect($orderA->fresh()->status)->toBe('completed')
        ->and($orderB->fresh()->status)->toBe('paid');
});

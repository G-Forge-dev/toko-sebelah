<?php

use App\Models\Order;
use App\Models\User;

test('regular users cannot open the admin area', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.products'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.orders'))->assertForbidden();
});

test('admins can open the admin area', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.products'))->assertOk();
    $this->actingAs($admin)->get(route('admin.orders'))->assertOk();
});

test('users cannot view another users order', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($otherUser)->get(route('orders.show', $order))->assertForbidden();
});

test('users can view their own order', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('orders.show', $order))->assertOk();
});

test('admins can view any order', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create();

    $this->actingAs($admin)->get(route('orders.show', $order))->assertOk();
});

test('users can view their order list', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertSee($order->code);
});

<?php

use App\Models\Payment;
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

test('users cannot view another users payment', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $payment = Payment::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($otherUser)->get(route('orders.show', $payment))->assertForbidden();
});

test('users can view their own payment', function () {
    $user = User::factory()->create();
    $payment = Payment::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('orders.show', $payment))->assertOk();
});

test('admins can view any payment', function () {
    $admin = User::factory()->admin()->create();
    $payment = Payment::factory()->create();

    $this->actingAs($admin)->get(route('orders.show', $payment))->assertOk();
});

test('users can view their payment list', function () {
    $user = User::factory()->create();
    $payment = Payment::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertSee($payment->code);
});

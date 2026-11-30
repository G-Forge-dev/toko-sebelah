<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;

beforeEach(function () {
    config(['midtrans.signature_secret_key' => 'signature-secret']);
});

/**
 * @return array<string, string>
 */
function midtransPayload(Payment $payment, string $transactionStatus, string $statusCode = '200'): array
{
    $grossAmount = number_format($payment->total, 2, '.', '');

    return [
        'order_id' => $payment->code,
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'transaction_status' => $transactionStatus,
        'transaction_id' => 'midtrans-transaction-123',
        'payment_type' => 'credit_card',
        'signature_key' => hash(
            'sha512',
            $payment->code.$statusCode.$grossAmount.config('midtrans.signature_secret_key'),
        ),
    ];
}

test('webhook rejects an invalid signature', function () {
    $payment = Payment::factory()->create(['status' => 'pending']);

    $payload = midtransPayload($payment, 'settlement');
    $payload['signature_key'] = str_repeat('0', 128);

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertForbidden();

    expect($payment->fresh()->status)->toBe('pending');
});

test('webhook marks a payment and all of its orders as paid exactly once', function () {
    $payment = Payment::factory()->create(['status' => 'pending', 'total' => 150000]);
    $orderA = Order::factory()->for($payment)->create(['status' => 'pending']);
    $orderB = Order::factory()->for($payment)->create(['status' => 'pending']);
    $payload = midtransPayload($payment, 'settlement');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    $payment->refresh();
    $orderA->refresh();
    $orderB->refresh();

    expect($payment->status)->toBe('paid')
        ->and($payment->midtrans_transaction_id)->toBe('midtrans-transaction-123')
        ->and($payment->payment_type)->toBe('credit_card')
        ->and($orderA->status)->toBe('paid')
        ->and($orderB->status)->toBe('paid');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect($payment->fresh()->status)->toBe('paid')
        ->and($orderA->fresh()->status)->toBe('paid')
        ->and($orderB->fresh()->status)->toBe('paid')
        ->and(Payment::query()->count())->toBe(1);
});

test('webhook expires a payment, cascades the status, and restores all store stock exactly once', function () {
    $productA = Product::factory()->create(['stock' => 10]);
    $productB = Product::factory()->create(['stock' => 10]);
    $payment = Payment::factory()->create(['status' => 'pending', 'total' => 50000]);

    $orderA = Order::factory()->for($payment)->create(['status' => 'pending', 'store_id' => $productA->store_id]);
    $orderB = Order::factory()->for($payment)->create(['status' => 'pending', 'store_id' => $productB->store_id]);

    OrderItem::factory()->create([
        'order_id' => $orderA->id,
        'product_id' => $productA->id,
        'product_name' => $productA->name,
        'price' => 25000,
        'qty' => 2,
    ]);
    OrderItem::factory()->create([
        'order_id' => $orderB->id,
        'product_id' => $productB->id,
        'product_name' => $productB->name,
        'price' => 15000,
        'qty' => 1,
    ]);

    $payload = midtransPayload($payment, 'expire');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect($payment->fresh()->status)->toBe('expired')
        ->and($orderA->fresh()->status)->toBe('expired')
        ->and($orderB->fresh()->status)->toBe('expired')
        ->and($productA->fresh()->stock)->toBe(12)
        ->and($productB->fresh()->stock)->toBe(11);

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect($payment->fresh()->status)->toBe('expired')
        ->and($productA->fresh()->stock)->toBe(12)
        ->and($productB->fresh()->stock)->toBe(11);
});

test('webhook rejects a notification whose gross amount does not match the payment', function () {
    $payment = Payment::factory()->create(['status' => 'pending', 'total' => 110000]);
    $payload = midtransPayload($payment, 'settlement');
    $payload['gross_amount'] = '99000.00';
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.signature_secret_key'),
    );

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertUnprocessable();

    expect($payment->fresh()->status)->toBe('pending');
});

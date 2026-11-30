<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

beforeEach(function () {
    config(['midtrans.signature_secret_key' => 'signature-secret']);
});

/**
 * @return array<string, string>
 */
function midtransPayload(Order $order, string $transactionStatus, string $statusCode = '200'): array
{
    $grossAmount = number_format($order->total, 2, '.', '');

    return [
        'order_id' => $order->code,
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'transaction_status' => $transactionStatus,
        'transaction_id' => 'midtrans-transaction-123',
        'payment_type' => 'credit_card',
        'signature_key' => hash(
            'sha512',
            $order->code.$statusCode.$grossAmount.config('midtrans.signature_secret_key'),
        ),
    ];
}

test('webhook rejects an invalid signature', function () {
    $order = Order::factory()->create(['status' => 'pending']);

    $payload = midtransPayload($order, 'settlement');
    $payload['signature_key'] = str_repeat('0', 128);

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertForbidden();

    expect($order->fresh()->status)->toBe('pending');
});

test('webhook marks an order as paid and ignores duplicate settlement notifications', function () {
    $order = Order::factory()->create(['status' => 'pending', 'total' => 110000]);
    $payload = midtransPayload($order, 'settlement');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    $order->refresh();

    expect($order->status)->toBe('paid')
        ->and($order->midtrans_transaction_id)->toBe('midtrans-transaction-123')
        ->and($order->payment_type)->toBe('credit_card');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect($order->fresh()->status)->toBe('paid')
        ->and(Order::query()->count())->toBe(1);
});

test('webhook expires an order and restores stock exactly once', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $order = Order::factory()->create(['status' => 'pending', 'total' => 50000]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'price' => 25000,
        'qty' => 2,
    ]);

    $payload = midtransPayload($order, 'expire');

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect($order->fresh()->status)->toBe('expired')
        ->and($product->fresh()->stock)->toBe(12);

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();

    expect($order->fresh()->status)->toBe('expired')
        ->and($product->fresh()->stock)->toBe(12);
});

test('webhook rejects a notification whose gross amount does not match the order', function () {
    $order = Order::factory()->create(['status' => 'pending', 'total' => 110000]);
    $payload = midtransPayload($order, 'settlement');
    $payload['gross_amount'] = '99000.00';
    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.signature_secret_key'),
    );

    $this->postJson(route('payments.midtrans.notification'), $payload)->assertUnprocessable();

    expect($order->fresh()->status)->toBe('pending');
});

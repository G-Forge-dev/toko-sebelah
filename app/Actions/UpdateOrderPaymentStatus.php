<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class UpdateOrderPaymentStatus
{
    /**
     * Apply a payment status notification to a pending order exactly once.
     */
    public function handle(Order $order, string $status, ?string $transactionId, ?string $paymentType): bool
    {
        return DB::transaction(function () use ($order, $status, $transactionId, $paymentType): bool {
            $lockedOrder = Order::query()->lockForUpdate()->find($order->id);

            if ($lockedOrder === null || $lockedOrder->status !== 'pending') {
                return false;
            }

            $lockedOrder->update([
                'status' => $status,
                'midtrans_transaction_id' => $transactionId,
                'payment_type' => $paymentType,
            ]);

            if (in_array($status, ['failed', 'expired'], true)) {
                foreach ($lockedOrder->items()->whereNotNull('product_id')->get() as $item) {
                    Product::query()
                        ->whereKey($item->product_id)
                        ->increment('stock', $item->qty);
                }
            }

            return true;
        });
    }
}

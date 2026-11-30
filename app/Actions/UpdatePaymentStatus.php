<?php

namespace App\Actions;

use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class UpdatePaymentStatus
{
    /**
     * Apply a payment status notification to a pending payment exactly once.
     */
    public function handle(Payment $payment, string $status, ?string $transactionId, ?string $paymentType): bool
    {
        return DB::transaction(function () use ($payment, $status, $transactionId, $paymentType): bool {
            $lockedPayment = Payment::query()->lockForUpdate()->find($payment->id);

            if ($lockedPayment === null || $lockedPayment->status !== 'pending') {
                return false;
            }

            $lockedPayment->update([
                'status' => $status,
                'midtrans_transaction_id' => $transactionId,
                'payment_type' => $paymentType,
            ]);

            $orders = $lockedPayment->orders()->get();

            foreach ($orders as $order) {
                $order->update(['status' => $status]);
            }

            if (in_array($status, ['failed', 'expired'], true)) {
                $items = OrderItem::query()
                    ->whereIn('order_id', $orders->pluck('id'))
                    ->whereNotNull('product_id')
                    ->get();

                foreach ($items as $item) {
                    Product::query()
                        ->whereKey($item->product_id)
                        ->increment('stock', $item->qty);
                }
            }

            return true;
        });
    }
}

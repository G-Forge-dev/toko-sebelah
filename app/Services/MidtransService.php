<?php

namespace App\Services;

use App\Models\Payment;
use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;

class MidtransService
{
    public function createSnapToken(Payment $payment): string
    {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;

        return Snap::getSnapToken([
            'transaction_details' => [
                'order_id' => $payment->code,
                'gross_amount' => (int) $payment->total,
            ],
            'customer_details' => [
                'first_name' => $payment->receiver_name,
                'phone' => $payment->phone,
            ],
        ]);
    }
}

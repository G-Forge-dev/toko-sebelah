<?php

namespace App\Http\Controllers;

use App\Actions\UpdatePaymentStatus;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, UpdatePaymentStatus $updatePaymentStatus): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signature = (string) $request->input('signature_key', '');
        $secret = (string) config('midtrans.signature_secret_key');

        if ($secret === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return response()->json(['message' => 'Invalid notification.'], 403);
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$secret);

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $payment = Payment::query()->where('code', $orderId)->first();

        if ($payment === null) {
            return response()->json(['message' => 'Payment not found.'], 404);
        }

        if ((float) $grossAmount !== (float) $payment->total) {
            return response()->json(['message' => 'Invalid gross amount.'], 422);
        }

        // shortcut: fraud_status is not distinguished (sandbox demo); split it if moving to real production.
        $status = match ((string) $request->input('transaction_status')) {
            'settlement', 'capture' => 'paid',
            'deny', 'cancel' => 'failed',
            'expire' => 'expired',
            default => null,
        };

        if ($status === null) {
            return response()->json(['message' => 'Notification ignored.']);
        }

        $updatePaymentStatus->handle(
            $payment,
            $status,
            $request->input('transaction_id'),
            $request->input('payment_type'),
        );

        return response()->json(['message' => 'OK']);
    }
}

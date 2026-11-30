@props(['status'])

@php
    [$color, $label] = match ($status) {
        'pending' => ['amber', 'Menunggu Pembayaran'],
        'paid' => ['lime', 'Dibayar'],
        'shipped' => ['blue', 'Dikirim'],
        'completed' => ['green', 'Selesai'],
        'failed' => ['red', 'Gagal'],
        'expired' => ['zinc', 'Kedaluwarsa'],
        default => ['zinc', ucfirst($status)],
    };
@endphp

<flux:badge :color="$color" size="sm">{{ $label }}</flux:badge>

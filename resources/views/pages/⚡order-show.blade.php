<?php

use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Pesanan')] class extends Component {
    public Payment $payment;

    public ?string $paymentMessage = null;

    public string $paymentVariant = 'secondary';

    public function mount(Payment $payment): void
    {
        $user = Auth::user();

        abort_unless($user !== null && ($payment->user_id === $user->id || $user->isAdmin()), 403);

        $this->payment = $payment->load(['orders.store', 'orders.items.product']);

        [$this->paymentMessage, $this->paymentVariant] = match (request('payment')) {
            'success' => ['Pembayaran diterima. Status pembelian akan diperbarui otomatis lewat notifikasi Midtrans.', 'success'],
            'pending' => ['Pembayaran sedang menunggu penyelesaian. Status akan diperbarui lewat notifikasi Midtrans.', 'warning'],
            'error' => ['Pembayaran belum berhasil. Kamu dapat menghubungi toko bila dana sudah terpotong.', 'danger'],
            default => [null, 'secondary'],
        };
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:button variant="ghost" icon="arrow-left" :href="route('orders.index')" wire:navigate>
                Kembali ke Pesanan
            </flux:button>
            <flux:heading size="xl" class="mt-2">{{ $payment->code }}</flux:heading>
            <flux:subheading>Dibuat {{ $payment->created_at->translatedFormat('d F Y, H:i') }}</flux:subheading>
        </div>

        <x-status-badge :status="$payment->status" />
    </div>

    @if ($paymentMessage !== null)
        <flux:callout :variant="$paymentVariant" icon="information-circle" class="mb-6">
            {{ $paymentMessage }}
        </flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-stone-200 bg-white p-6">
                <flux:heading size="lg">Alamat Pengiriman</flux:heading>
                <div class="mt-3 space-y-1 text-sm text-stone-600">
                    <p class="font-medium text-stone-900">{{ $payment->receiver_name }}</p>
                    <p>{{ $payment->phone }}</p>
                    <p>{{ $payment->address }}</p>
                    <p>{{ $payment->city }} {{ $payment->postal_code }}</p>
                </div>
            </div>

            @foreach ($payment->orders as $order)
                <div class="overflow-hidden rounded-xl border border-stone-200 bg-white" wire:key="payment-order-{{ $order->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 p-6">
                        <div>
                            <flux:heading size="lg">{{ $order->store->name }}</flux:heading>
                            <flux:text class="text-sm">Paket dari toko ini dikirim dan diproses terpisah.</flux:text>
                        </div>
                        <x-status-badge :status="$order->status" />
                    </div>

                    <flux:table container:class="overflow-x-auto">
                        <flux:table.columns>
                            <flux:table.column>Produk</flux:table.column>
                            <flux:table.column>Harga</flux:table.column>
                            <flux:table.column>Qty</flux:table.column>
                            <flux:table.column>Jumlah</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($order->items as $item)
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell>
                                        <div class="flex items-center gap-3">
                                            @if ($item->product)
                                                <img
                                                    src="{{ $item->product->imageUrl() }}"
                                                    alt="{{ $item->product_name }}"
                                                    class="size-10 rounded-md object-cover"
                                                >
                                            @endif
                                            <div>
                                                <p class="font-medium">{{ $item->product_name }}</p>
                                                @if ($item->product === null)
                                                    <p class="text-xs text-stone-500">Produk sudah tidak tersedia</p>
                                                @endif
                                            </div>
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap">{{ \App\Support\Money::format($item->price) }}</flux:table.cell>
                                    <flux:table.cell>{{ $item->qty }}</flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap font-medium">
                                        {{ \App\Support\Money::format($item->price * $item->qty) }}
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    <dl class="space-y-2 border-t border-stone-200 p-6 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Subtotal toko</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format($order->subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Ongkir</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format($order->shipping_cost) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-stone-200 pt-2 text-base">
                            <dt class="font-semibold">Total paket</dt>
                            <dd class="font-semibold">{{ \App\Support\Money::format($order->total) }}</dd>
                        </div>
                    </dl>
                </div>
            @endforeach
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="space-y-4 rounded-xl border border-stone-200 bg-white p-6">
                <flux:heading size="lg">Pembayaran</flux:heading>

                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">Subtotal</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($payment->subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">Ongkir</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($payment->shipping_cost) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-stone-200 pt-3 text-base">
                        <dt class="font-semibold">Total</dt>
                        <dd class="font-semibold">{{ \App\Support\Money::format($payment->total) }}</dd>
                    </div>

                    @if ($payment->payment_type)
                        <div class="flex justify-between gap-4 border-t border-stone-200 pt-3">
                            <dt class="text-stone-500">Metode</dt>
                            <dd class="font-medium">{{ strtoupper($payment->payment_type) }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($payment->status === 'pending')
                    <flux:callout variant="secondary" icon="clock">
                        Menunggu pembayaran. Status pembelian dan semua paket akan berubah otomatis setelah Midtrans mengirim notifikasi.
                    </flux:callout>
                @endif
            </div>
        </aside>
    </div>
</div>

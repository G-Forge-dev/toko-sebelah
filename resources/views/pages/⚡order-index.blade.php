<?php

use App\Models\Payment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pesanan Saya')] class extends Component {
    /**
     * @return Collection<int, Payment>
     */
    #[Computed]
    public function payments(): Collection
    {
        return Auth::user()->payments()->withCount('orders')->latest()->get();
    }
}; ?>

<div>
    <div class="mb-6">
        <flux:heading size="xl">Pesanan Saya</flux:heading>
        <flux:subheading>Semua pembelian yang pernah kamu buat.</flux:subheading>
    </div>

    @if ($this->payments->isEmpty())
        <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <flux:icon.clipboard-document-list class="mx-auto size-10 text-stone-400" />
            <flux:heading class="mt-4">Belum ada pesanan</flux:heading>
            <flux:text class="mt-1">Pesanan pertamamu akan muncul di sini.</flux:text>
            <flux:button variant="primary" :href="route('home')" wire:navigate class="mt-5">
                Mulai Belanja
            </flux:button>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
            <flux:table container:class="overflow-x-auto">
                <flux:table.columns>
                    <flux:table.column>Kode</flux:table.column>
                    <flux:table.column>Tanggal</flux:table.column>
                    <flux:table.column>Paket</flux:table.column>
                    <flux:table.column>Total</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($this->payments as $payment)
                        <flux:table.row :key="$payment->id">
                            <flux:table.cell class="whitespace-nowrap font-medium">{{ $payment->code }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $payment->created_at->translatedFormat('d M Y, H:i') }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $payment->orders_count }} toko</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ \App\Support\Money::format($payment->total) }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <x-status-badge :status="$payment->status" />
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap text-right">
                                <flux:button size="sm" variant="ghost" :href="route('orders.show', $payment)" wire:navigate>
                                    Detail
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif
</div>

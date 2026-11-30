<?php

use App\Models\Order;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kelola Pesanan')] class extends Component {
    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function orders(): Collection
    {
        return Order::query()->with(['payment.user', 'store'])->latest()->get();
    }

    public function markShipped(int $orderId): void
    {
        $this->authorizeAdmin();

        $updated = Order::query()
            ->whereKey($orderId)
            ->where('status', 'paid')
            ->update(['status' => 'shipped']);

        if ($updated === 0) {
            Flux::toast(variant: 'danger', text: 'Pesanan tidak dapat ditandai dikirim.');

            return;
        }

        Flux::toast(variant: 'success', text: 'Pesanan ditandai dikirim.');
    }

    public function markCompleted(int $orderId): void
    {
        $this->authorizeAdmin();

        $updated = Order::query()
            ->whereKey($orderId)
            ->where('status', 'shipped')
            ->update(['status' => 'completed']);

        if ($updated === 0) {
            Flux::toast(variant: 'danger', text: 'Pesanan tidak dapat ditandai selesai.');

            return;
        }

        Flux::toast(variant: 'success', text: 'Pesanan ditandai selesai.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin() === true, 403);
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Kelola Pesanan</flux:heading>
            <flux:subheading>Proses paket per toko yang sudah dibayar dan dikirim.</flux:subheading>
        </div>

        <flux:button variant="ghost" icon="shopping-bag" :href="route('admin.products')" wire:navigate>
            Kelola Produk
        </flux:button>
    </div>

    @if ($this->orders->isEmpty())
        <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <flux:text>Belum ada pesanan.</flux:text>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
            <flux:table container:class="overflow-x-auto">
                <flux:table.columns>
                    <flux:table.column>Kode</flux:table.column>
                    <flux:table.column>Toko</flux:table.column>
                    <flux:table.column>Pembeli</flux:table.column>
                    <flux:table.column>Tanggal</flux:table.column>
                    <flux:table.column>Total</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Aksi</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($this->orders as $order)
                        <flux:table.row :key="$order->id">
                            <flux:table.cell class="whitespace-nowrap">
                                <a
                                    href="{{ route('orders.show', $order->payment) }}"
                                    wire:navigate
                                    class="font-medium text-lime-700 hover:underline"
                                >
                                    {{ $order->payment->code }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap font-medium">{{ $order->store->name }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <p class="font-medium">{{ $order->payment->user->name }}</p>
                                <p class="text-xs text-stone-500">{{ $order->payment->user->email }}</p>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ \App\Support\Money::format($order->total) }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                <x-status-badge :status="$order->status" />
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">
                                @if ($order->status === 'paid')
                                    <flux:button size="sm" variant="primary" icon="truck" wire:click="markShipped({{ $order->id }})">
                                        Tandai Dikirim
                                    </flux:button>
                                @elseif ($order->status === 'shipped')
                                    <flux:button size="sm" variant="primary" icon="check-circle" wire:click="markCompleted({{ $order->id }})">
                                        Tandai Selesai
                                    </flux:button>
                                @else
                                    <span class="text-sm text-stone-400">&mdash;</span>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif
</div>

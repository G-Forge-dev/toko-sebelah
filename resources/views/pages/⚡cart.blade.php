<?php

use App\Models\CartItem;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Keranjang')] class extends Component {
    /**
     * @return Collection<int, CartItem>
     */
    #[Computed]
    public function items(): Collection
    {
        return Auth::user()->cartItems()->with('product')->latest()->get();
    }

    #[Computed]
    public function subtotal(): int
    {
        return $this->items->sum(fn (CartItem $item): int => $item->product->price * $item->qty);
    }

    #[Computed]
    public function total(): int
    {
        return $this->subtotal + (int) config('shop.shipping_flat_cost');
    }

    public function increment(int $itemId): void
    {
        $cartItem = $this->ownedItem($itemId);

        if ($cartItem->qty >= 99) {
            Flux::toast(variant: 'danger', text: 'Maksimal 99 item per produk.');

            return;
        }

        if ($cartItem->qty + 1 > $cartItem->product->stock) {
            Flux::toast(variant: 'danger', text: 'Stok tersisa '.$cartItem->product->stock.'.');

            return;
        }

        $cartItem->increment('qty');
    }

    public function decrement(int $itemId): void
    {
        $cartItem = $this->ownedItem($itemId);

        if ($cartItem->qty <= 1) {
            $cartItem->delete();

            return;
        }

        $cartItem->decrement('qty');
    }

    public function remove(int $itemId): void
    {
        $this->ownedItem($itemId)->delete();
    }

    private function ownedItem(int $itemId): CartItem
    {
        return Auth::user()->cartItems()->with('product')->findOrFail($itemId);
    }
}; ?>

<div>
    <div class="mb-6">
        <flux:heading size="xl">Keranjang</flux:heading>
        <flux:subheading>Periksa barangmu sebelum melanjutkan ke pembayaran.</flux:subheading>
    </div>

    @if ($this->items->isEmpty())
        <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <flux:icon.shopping-cart class="mx-auto size-10 text-stone-400" />
            <flux:heading class="mt-4">Keranjang masih kosong</flux:heading>
            <flux:text class="mt-1">Yuk, pilih barang dari katalog terlebih dahulu.</flux:text>
            <flux:button variant="primary" :href="route('home')" wire:navigate class="mt-5">
                Lihat Katalog
            </flux:button>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                @foreach ($this->items as $item)
                    <div class="rounded-xl border border-stone-200 bg-white p-4" wire:key="cart-item-{{ $item->id }}">
                        <div class="flex gap-4">
                            <a href="{{ route('products.show', $item->product) }}" wire:navigate class="shrink-0">
                                <img
                                    src="{{ $item->product->imageUrl() }}"
                                    alt="{{ $item->product->name }}"
                                    class="size-20 rounded-lg object-cover"
                                >
                            </a>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <a
                                            href="{{ route('products.show', $item->product) }}"
                                            wire:navigate
                                            class="font-medium text-stone-900 hover:text-lime-700"
                                        >
                                            {{ $item->product->name }}
                                        </a>
                                        <p class="mt-1 text-sm text-stone-500">
                                            {{ \App\Support\Money::format($item->product->price) }} / item
                                        </p>
                                    </div>

                                    <flux:button
                                        variant="ghost"
                                        size="sm"
                                        icon="trash"
                                        wire:click="remove({{ $item->id }})"
                                        aria-label="Hapus {{ $item->product->name }}"
                                    />
                                </div>

                                @if ($item->qty > $item->product->stock)
                                    <flux:callout variant="danger" icon="exclamation-triangle" class="mt-3">
                                        Stok tersisa {{ $item->product->stock }}. Jumlah di keranjang akan dikoreksi saat checkout.
                                    </flux:callout>
                                @endif

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <flux:button
                                            variant="filled"
                                            size="sm"
                                            icon="minus"
                                            wire:click="decrement({{ $item->id }})"
                                            aria-label="Kurangi jumlah"
                                        />
                                        <span class="w-10 text-center font-medium">{{ $item->qty }}</span>
                                        <flux:button
                                            variant="filled"
                                            size="sm"
                                            icon="plus"
                                            wire:click="increment({{ $item->id }})"
                                            aria-label="Tambah jumlah"
                                        />
                                    </div>

                                    <p class="font-semibold text-stone-900">
                                        {{ \App\Support\Money::format($item->product->price * $item->qty) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-xl border border-stone-200 bg-white p-6">
                    <flux:heading size="lg">Ringkasan</flux:heading>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Subtotal</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format($this->subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-500">Ongkir</dt>
                            <dd class="font-medium">{{ \App\Support\Money::format((int) config('shop.shipping_flat_cost')) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-stone-200 pt-3 text-base">
                            <dt class="font-semibold">Total</dt>
                            <dd class="font-semibold">{{ \App\Support\Money::format($this->total) }}</dd>
                        </div>
                    </dl>

                    <flux:button variant="primary" :href="route('checkout')" wire:navigate class="mt-6 w-full">
                        Checkout
                    </flux:button>

                    <flux:button variant="ghost" :href="route('home')" wire:navigate class="mt-2 w-full">
                        Lanjut Belanja
                    </flux:button>
                </div>
            </aside>
        </div>
    @endif
</div>

<?php

use App\Models\CartItem;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Produk')] class extends Component {
    public Product $product;

    public function addToCart(): void
    {
        if (Auth::guest()) {
            session()->put('url.intended', route('products.show', $this->product));
            session()->flash('status', 'Silakan masuk terlebih dahulu untuk berbelanja.');

            $this->redirectRoute('login');

            return;
        }

        if ($this->product->stock < 1) {
            Flux::toast(variant: 'danger', text: 'Stok produk ini habis.');

            return;
        }

        $cartItem = CartItem::query()->firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $this->product->id,
        ]);

        $newQuantity = ($cartItem->exists ? $cartItem->qty : 0) + 1;

        if ($newQuantity > 99) {
            Flux::toast(variant: 'danger', text: 'Maksimal 99 item per produk.');

            return;
        }

        if ($newQuantity > $this->product->stock) {
            Flux::toast(variant: 'danger', text: 'Stok tersisa '.$this->product->stock.'.');

            return;
        }

        $cartItem->qty = $newQuantity;
        $cartItem->save();

        Flux::toast(variant: 'success', text: 'Produk ditambahkan ke keranjang.');
    }
}; ?>

<div>
    <div class="mb-6">
        <flux:button variant="ghost" icon="arrow-left" :href="route('home')" wire:navigate>
            Kembali ke katalog
        </flux:button>
    </div>

    <div class="grid gap-8 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="aspect-square w-full object-cover">
        </div>

        <div class="flex flex-col">
            <div class="flex flex-wrap items-center gap-2">
                <flux:badge :color="$product->stock > 0 ? 'lime' : 'red'" size="sm">
                    {{ $product->stock > 0 ? 'Stok tersedia' : 'Stok habis' }}
                </flux:badge>

                @if ($product->stock > 0)
                    <flux:text class="text-sm">Sisa {{ $product->stock }} barang</flux:text>
                @endif
            </div>

            <h1 class="mt-3 text-3xl font-bold tracking-tight text-stone-900">{{ $product->name }}</h1>
            <p class="mt-2 text-2xl font-semibold text-lime-700">{{ \App\Support\Money::format($product->price) }}</p>
            <p class="mt-2 text-sm text-stone-500">
                Dijual oleh
                <a
                    href="{{ route('stores.show', $product->store) }}"
                    wire:navigate
                    class="font-medium text-lime-700 hover:underline"
                >
                    {{ $product->store->name }}
                </a>
            </p>

            <div class="mt-6 max-w-none text-stone-600">
                {!! nl2br(e($product->description)) !!}
            </div>

            <div class="mt-8">
                <flux:button
                    variant="primary"
                    icon="shopping-cart"
                    wire:click="addToCart"
                    :disabled="$product->stock === 0"
                    class="w-full sm:w-auto"
                >
                    {{ $product->stock === 0 ? 'Stok Habis' : 'Tambah ke Keranjang' }}
                </flux:button>

                @guest
                    <p class="mt-3 text-sm text-stone-500">
                        Kamu perlu <flux:link :href="route('login')" wire:navigate>masuk</flux:link> untuk berbelanja.
                    </p>
                @endguest
            </div>
        </div>
    </div>
</div>

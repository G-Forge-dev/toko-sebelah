<?php

use App\Models\Product;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Katalog Produk')] class extends Component {
    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return Product::query()->with('store')->latest()->get();
    }
}; ?>

<div>
    <section class="mb-8 rounded-2xl bg-linear-to-br from-lime-100 via-stone-100 to-amber-100 p-6 sm:p-10">
        <p class="text-sm font-semibold uppercase tracking-widest text-lime-700">Toko Sebelah</p>
        <h1 class="mt-2 max-w-2xl text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">
            Barang bagus dari toko sebelah, langsung ke rumahmu.
        </h1>
        <p class="mt-3 max-w-xl text-stone-600">
            Kaos, tas, tumbler, dan barang harian lain dengan harga bersahabat. Pembayaran aman lewat Midtrans.
        </p>
    </section>

    <div class="mb-4 flex items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Katalog</flux:heading>
            <flux:subheading>{{ $this->products->count() }} produk tersedia</flux:subheading>
        </div>
    </div>

    @if ($this->products->isEmpty())
        <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <flux:text>Belum ada produk. Silakan kembali lagi nanti.</flux:text>
        </div>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($this->products as $product)
                <x-product-card :product="$product" wire:key="product-{{ $product->id }}" />
            @endforeach
        </div>
    @endif
</div>

<?php

use App\Models\Store;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Toko')] class extends Component {
    public Store $store;

    /**
     * @return Collection<int, \App\Models\Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return $this->store->products()->with('store')->latest()->get();
    }
}; ?>

<div>
    <div class="mb-6">
        <flux:button variant="ghost" icon="arrow-left" :href="route('home')" wire:navigate>
            Kembali ke katalog
        </flux:button>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" class="mb-6">
            {{ session('status') }}
        </flux:callout>
    @endif

    <section class="mb-8 rounded-2xl border border-stone-200 bg-white p-6 sm:p-10">
        <p class="text-sm font-semibold uppercase tracking-widest text-lime-700">Toko</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-stone-900 sm:text-4xl">{{ $store->name }}</h1>
        <p class="mt-3 max-w-2xl text-stone-600">{{ $store->description }}</p>
        <p class="mt-4 text-sm text-stone-500">{{ $this->products->count() }} produk tersedia</p>
    </section>

    @if ($this->products->isEmpty())
        <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <flux:text>Toko ini belum memiliki produk.</flux:text>
        </div>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($this->products as $product)
                <x-product-card :product="$product" wire:key="store-product-{{ $product->id }}" />
            @endforeach
        </div>
    @endif
</div>

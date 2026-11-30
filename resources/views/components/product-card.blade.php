@props(['product'])

<div
    class="group flex flex-col overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
    {{ $attributes }}
>
    <a href="{{ route('products.show', $product) }}" wire:navigate class="flex flex-1 flex-col">
        <div class="relative aspect-square overflow-hidden bg-stone-100">
            <img
                src="{{ $product->imageUrl() }}"
                alt="{{ $product->name }}"
                loading="lazy"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            >

            @if ($product->stock === 0)
                <div class="absolute inset-0 grid place-items-center bg-stone-900/50">
                    <flux:badge color="red">Stok Habis</flux:badge>
                </div>
            @endif
        </div>

        <div class="flex flex-1 flex-col gap-1 px-4 pt-4">
            <h2 class="line-clamp-2 font-medium text-stone-900">{{ $product->name }}</h2>
            <p class="mt-auto text-lg font-semibold text-stone-900">{{ \App\Support\Money::format($product->price) }}</p>
        </div>
    </a>

    <div class="flex items-center justify-between gap-3 px-4 pb-4 pt-2">
        <a
            href="{{ route('stores.show', $product->store) }}"
            wire:navigate
            title="{{ $product->store->name }}"
            class="min-w-0 truncate text-sm font-medium text-lime-700 hover:underline"
        >
            {{ $product->store->name }}
        </a>

        @if ($product->stock > 0)
            <p class="shrink-0 text-sm text-stone-500">Stok {{ $product->stock }}</p>
        @else
            <p class="shrink-0 text-sm text-red-600">Stok habis</p>
        @endif
    </div>
</div>

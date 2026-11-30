@props(['product'])

<a
    href="{{ route('products.show', $product) }}"
    wire:navigate
    class="group flex flex-col overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
    {{ $attributes }}
>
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

    <div class="flex flex-1 flex-col gap-1 p-4">
        <h2 class="line-clamp-2 font-medium text-stone-900">{{ $product->name }}</h2>
        <p class="mt-auto text-lg font-semibold text-stone-900">{{ \App\Support\Money::format($product->price) }}</p>

        @if ($product->stock > 0)
            <p class="text-sm text-stone-500">Stok {{ $product->stock }}</p>
        @else
            <p class="text-sm text-red-600">Stok habis</p>
        @endif
    </div>
</a>

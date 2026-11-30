<?php

use App\Actions\CreateOrder;
use App\Exceptions\InsufficientStockException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Store;
use App\Services\MidtransService;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Checkout')] class extends Component {
    public string $receiver_name = '';

    public string $phone = '';

    public string $address = '';

    public string $city = '';

    public string $postal_code = '';

    public function mount(): void
    {
        if (! Auth::user()->cartItems()->exists()) {
            Flux::toast(variant: 'danger', text: 'Keranjang masih kosong.');

            $this->redirectRoute('cart');

            return;
        }

        $this->receiver_name = Auth::user()->name;
    }

    /**
     * @return Collection<int, CartItem>
     */
    #[Computed]
    public function items(): Collection
    {
        return Auth::user()->cartItems()->with('product.store')->latest()->get();
    }

    /**
     * @return Collection<int, array{store: Store, items: Collection<int, CartItem>, subtotal: int, shipping_cost: int, total: int}>
     */
    #[Computed]
    public function groups(): Collection
    {
        $shippingCost = (int) config('shop.shipping_flat_cost');

        return $this->items
            ->groupBy(fn (CartItem $item): int => $item->product->store_id)
            ->map(function (Collection $items) use ($shippingCost): array {
                $store = $items->firstOrFail()->product->store;
                $subtotal = $items->sum(fn (CartItem $item): int => $item->product->price * $item->qty);

                return [
                    'store' => $store,
                    'items' => $items,
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shippingCost,
                    'total' => $subtotal + $shippingCost,
                ];
            })
            ->values();
    }

    #[Computed]
    public function subtotal(): int
    {
        return $this->groups->sum('subtotal');
    }

    #[Computed]
    public function shippingTotal(): int
    {
        return $this->groups->sum('shipping_cost');
    }

    #[Computed]
    public function total(): int
    {
        return $this->subtotal + $this->shippingTotal;
    }

    public function placeOrder(): void
    {
        $validated = $this->validate([
            'receiver_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'min:10', 'max:300'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
        ]);

        $cartItems = Auth::user()->cartItems()->with('product.store')->get();

        if ($cartItems->isEmpty()) {
            $this->redirectRoute('cart');

            return;
        }

        try {
            $payment = app(CreateOrder::class)->handle(Auth::user(), $cartItems, $validated);
        } catch (InsufficientStockException) {
            $this->correctCartQuantities($cartItems);

            $this->addError('cart', 'Stok berubah, keranjang telah dikoreksi. Silakan periksa kembali.');

            return;
        }

        try {
            $token = app(MidtransService::class)->createSnapToken($payment);
        } catch (\Throwable $exception) {
            report($exception);

            Flux::toast(variant: 'danger', text: 'Pembayaran dibuat, tetapi Snap gagal dimulai. Silakan coba lagi.');
            $this->redirectRoute('orders.show', $payment);

            return;
        }

        $this->dispatch('snap-token', token: $token, paymentUrl: route('orders.show', $payment));
    }

    /**
     * @param  Collection<int, CartItem>  $cartItems
     */
    private function correctCartQuantities(Collection $cartItems): void
    {
        foreach ($cartItems as $cartItem) {
            $product = Product::query()->find($cartItem->product_id);

            if ($product === null || $product->stock < 1) {
                $cartItem->delete();

                continue;
            }

            if ($cartItem->qty > $product->stock) {
                $cartItem->update(['qty' => $product->stock]);
            }
        }
    }
}; ?>

<div>
    <div class="mb-6">
        <flux:heading size="xl">Checkout</flux:heading>
        <flux:subheading>Lengkapi alamat pengiriman, lalu bayar dengan Midtrans.</flux:subheading>
    </div>

    @error('cart')
        <flux:callout variant="danger" icon="exclamation-triangle" class="mb-6">
            {{ $message }}
        </flux:callout>
    @enderror

    @if (blank(config('midtrans.client_key')) || blank(config('midtrans.server_key')))
        <flux:callout variant="warning" icon="exclamation-triangle" class="mb-6">
            Kunci Midtrans belum lengkap. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY sandbox di `.env` agar pembayaran dapat dibuka.
        </flux:callout>
    @endif

    <form wire:submit="placeOrder" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 rounded-xl border border-stone-200 bg-white p-6 lg:col-span-2">
            <flux:heading size="lg">Alamat Pengiriman</flux:heading>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <flux:input wire:model="receiver_name" label="Nama Penerima" type="text" required autocomplete="name" />
                    <flux:error name="receiver_name" />
                </div>
                <div>
                    <flux:input wire:model="phone" label="Telepon" type="text" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
                    <flux:error name="phone" />
                </div>
            </div>

            <div>
                <flux:textarea wire:model="address" label="Alamat Lengkap" rows="3" required autocomplete="street-address" />
                <flux:error name="address" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <flux:input wire:model="city" label="Kota" type="text" required autocomplete="address-level2" />
                    <flux:error name="city" />
                </div>
                <div>
                    <flux:input wire:model="postal_code" label="Kode Pos" type="text" required autocomplete="postal-code" />
                    <flux:error name="postal_code" />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-stone-200 pt-5">
                <flux:button type="submit" variant="primary" icon="credit-card" wire:loading.attr="disabled">
                    <span wire:loading.remove>Bayar Sekarang</span>
                    <span wire:loading>Memproses...</span>
                </flux:button>

                <flux:button variant="ghost" :href="route('cart')" wire:navigate>Kembali ke Keranjang</flux:button>
            </div>
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="space-y-5 rounded-xl border border-stone-200 bg-white p-6">
                <flux:heading size="lg">Ringkasan Pesanan</flux:heading>

                @foreach ($this->groups as $group)
                    <div class="space-y-3 border-t border-stone-200 pt-4 first:border-t-0 first:pt-0" wire:key="checkout-store-{{ $group['store']->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-medium text-stone-900">{{ $group['store']->name }}</p>
                                <flux:text class="text-sm">{{ $group['items']->count() }} jenis produk</flux:text>
                            </div>
                            <flux:badge size="sm" color="zinc">{{ \App\Support\Money::format($group['shipping_cost']) }} ongkir</flux:badge>
                        </div>

                        <ul class="divide-y divide-stone-100">
                            @foreach ($group['items'] as $item)
                                <li class="flex items-start justify-between gap-3 py-2" wire:key="checkout-item-{{ $item->id }}">
                                    <div>
                                        <p class="text-sm font-medium">{{ $item->product->name }}</p>
                                        <p class="text-xs text-stone-500">{{ $item->qty }} &times; {{ \App\Support\Money::format($item->product->price) }}</p>
                                    </div>
                                    <p class="text-sm font-medium">{{ \App\Support\Money::format($item->product->price * $item->qty) }}</p>
                                </li>
                            @endforeach
                        </ul>

                        <dl class="space-y-1 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-stone-500">Subtotal toko</dt>
                                <dd class="font-medium">{{ \App\Support\Money::format($group['subtotal']) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-stone-500">Ongkir</dt>
                                <dd class="font-medium">{{ \App\Support\Money::format($group['shipping_cost']) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 border-t border-stone-100 pt-1">
                                <dt class="font-medium">Total paket</dt>
                                <dd class="font-semibold">{{ \App\Support\Money::format($group['total']) }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach

                <dl class="space-y-3 border-t border-stone-200 pt-4 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">Subtotal</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($this->subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-stone-500">Total ongkir</dt>
                        <dd class="font-medium">{{ \App\Support\Money::format($this->shippingTotal) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-stone-200 pt-3 text-base">
                        <dt class="font-semibold">Total pembayaran</dt>
                        <dd class="font-semibold">{{ \App\Support\Money::format($this->total) }}</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </form>
</div>

@assets
<script
    src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ config('midtrans.client_key') }}"
></script>
@endassets

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-stone-50 text-stone-900 antialiased">
        <header class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
                @php($userStore = auth()->user()?->store)

                <x-app-logo :href="route('home')" wire:navigate />

                <nav class="hidden items-center gap-1 sm:flex">
                    <flux:button variant="ghost" :href="route('home')" wire:navigate icon="squares-2x2">
                        Katalog
                    </flux:button>

                    @auth
                        <flux:button variant="ghost" :href="route('orders.index')" wire:navigate icon="clipboard-document-list">
                            Pesanan Saya
                        </flux:button>

                        @if ($userStore)
                            <flux:button variant="ghost" :href="route('stores.show', $userStore)" wire:navigate icon="building-storefront">
                                Toko Saya
                            </flux:button>
                        @else
                            <flux:button variant="ghost" :href="route('stores.create')" wire:navigate icon="plus">
                                Buka Toko
                            </flux:button>
                        @endif

                        @if (auth()->user()->isAdmin())
                            <flux:button variant="ghost" :href="route('admin.products')" wire:navigate icon="wrench-screwdriver">
                                Admin
                            </flux:button>
                        @endif
                    @endauth
                </nav>

                <flux:spacer />

                @auth
                    <flux:button variant="ghost" :href="route('cart')" wire:navigate icon="shopping-cart" class="relative">
                        <span class="hidden sm:inline">Keranjang</span>
                        @php($cartCount = auth()->user()->cartItems()->sum('qty'))
                        @if ($cartCount > 0)
                            <flux:badge size="sm" color="lime" class="ms-1">{{ $cartCount }}</flux:badge>
                        @endif
                    </flux:button>

                    <flux:dropdown position="bottom" align="end">
                        <flux:button variant="ghost" icon="user" icon-trailing="chevron-down">
                            <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                        </flux:button>

                        <flux:menu>
                            <flux:menu.item :href="route('orders.index')" wire:navigate icon="clipboard-document-list">
                                Pesanan Saya
                            </flux:menu.item>

                            @if ($userStore)
                                <flux:menu.item :href="route('stores.show', $userStore)" wire:navigate icon="building-storefront">
                                    Toko Saya
                                </flux:menu.item>
                            @else
                                <flux:menu.item :href="route('stores.create')" wire:navigate icon="building-storefront">
                                    Buka Toko
                                </flux:menu.item>
                            @endif

                            <flux:menu.item :href="route('profile.edit')" wire:navigate icon="cog">
                                Pengaturan
                            </flux:menu.item>

                            @if (auth()->user()->isAdmin())
                                <flux:menu.separator />
                                <flux:menu.item :href="route('admin.products')" wire:navigate icon="wrench-screwdriver">
                                    Kelola Produk
                                </flux:menu.item>
                                <flux:menu.item :href="route('admin.orders')" wire:navigate icon="truck">
                                    Kelola Pesanan
                                </flux:menu.item>
                            @endif

                            <flux:menu.separator />
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">
                                    Keluar
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                @else
                    <flux:button variant="ghost" :href="route('login')" wire:navigate>Masuk</flux:button>
                    <flux:button variant="primary" :href="route('register')" wire:navigate>Daftar</flux:button>
                @endauth
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-4 text-center text-sm text-stone-500 sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} Toko Sebelah.
            </div>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

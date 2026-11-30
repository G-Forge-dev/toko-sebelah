<?php

use App\Models\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Buka Toko')] class extends Component {
    public string $name = '';

    public string $description = '';

    public function mount(): void
    {
        if ($store = Auth::user()->store()->first()) {
            session()->flash('status', 'Kamu sudah memiliki toko.');

            $this->redirectRoute('stores.show', $store);
        }
    }

    public function create(): void
    {
        $user = Auth::user();

        if ($existingStore = $user->store()->first()) {
            session()->flash('status', 'Kamu sudah memiliki toko. Satu akun hanya boleh memiliki satu toko.');

            $this->redirectRoute('stores.show', $existingStore);

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(Store::class, 'name')],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $store = Store::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'description' => $validated['description'],
            'is_active' => true,
        ]);

        session()->flash('status', 'Toko berhasil dibuat.');

        $this->redirectRoute('stores.show', $store);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base === '' ? 'toko' : $base;
        $slug = $base;
        $suffix = 2;

        while (Store::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}; ?>

<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <flux:heading size="xl">Buka Toko</flux:heading>
        <flux:subheading>Buat toko sendiri dan mulai jualan di Toko Sebelah.</flux:subheading>
    </div>

    <form wire:submit="create" class="space-y-5 rounded-xl border border-stone-200 bg-white p-6">
        <div>
            <flux:input wire:model="name" label="Nama Toko" type="text" required autofocus />
            <flux:error name="name" />
            <flux:text class="mt-1 text-sm">Alamat halaman toko dibuat otomatis dari nama toko.</flux:text>
        </div>

        <div>
            <flux:textarea wire:model="description" label="Deskripsi Toko" rows="4" required />
            <flux:error name="description" />
        </div>

        <flux:callout variant="secondary" icon="information-circle">
            Satu akun hanya dapat memiliki satu toko. Toko langsung aktif setelah dibuat.
        </flux:callout>

        <div class="flex flex-wrap items-center gap-3">
            <flux:button type="submit" variant="primary" icon="building-storefront" wire:loading.attr="disabled">
                Buka Toko
            </flux:button>
            <flux:button variant="ghost" :href="route('home')" wire:navigate>Batal</flux:button>
        </div>
    </form>
</div>

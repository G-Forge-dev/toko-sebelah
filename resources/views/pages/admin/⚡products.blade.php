<?php

use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Kelola Produk')] class extends Component {
    use WithFileUploads;

    public bool $showProductModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $name = '';

    public string $price = '';

    public string $stock = '';

    public string $description = '';

    public $image = null;

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function products(): Collection
    {
        return Product::query()->latest()->get();
    }

    #[Computed]
    public function editingProduct(): ?Product
    {
        return $this->editingId === null ? null : Product::query()->find($this->editingId);
    }

    public function openCreate(): void
    {
        $this->authorizeAdmin();

        $this->reset(['editingId', 'name', 'price', 'stock', 'description', 'image']);
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function openEdit(int $productId): void
    {
        $this->authorizeAdmin();

        $product = Product::query()->findOrFail($productId);

        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->price = (string) $product->price;
        $this->stock = (string) $product->stock;
        $this->description = $product->description;
        $this->image = null;
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data = [
            'name' => $validated['name'],
            'price' => (int) $validated['price'],
            'stock' => (int) $validated['stock'],
            'description' => $validated['description'],
        ];

        if ($this->image !== null) {
            $data['image_blob'] = (string) $this->image->get();
            $data['image_mime'] = $this->image->getMimeType();
        }

        if ($this->editingId === null) {
            $store = Auth::user()->store()->first();

            if ($store === null) {
                Flux::toast(variant: 'danger', text: 'Akun admin belum memiliki toko untuk menampung produk.');

                return;
            }

            Product::create([
                ...$data,
                'store_id' => $store->id,
            ]);
            $message = 'Produk berhasil ditambahkan.';
        } else {
            Product::query()->findOrFail($this->editingId)->update($data);
            $message = 'Produk berhasil diperbarui.';
        }

        $this->showProductModal = false;
        $this->reset(['editingId', 'name', 'price', 'stock', 'description', 'image']);

        Flux::toast(variant: 'success', text: $message);
    }

    public function confirmDelete(int $productId): void
    {
        $this->authorizeAdmin();

        $this->deletingId = $productId;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $this->authorizeAdmin();

        if ($this->deletingId === null) {
            return;
        }

        Product::query()->findOrFail($this->deletingId)->delete();

        $this->showDeleteModal = false;
        $this->reset(['deletingId']);

        Flux::toast(variant: 'success', text: 'Produk dihapus. Riwayat pesanan tetap menyimpan data produk.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin() === true, 403);
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Kelola Produk</flux:heading>
            <flux:subheading>Tambah, ubah, dan hapus produk toko.</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="openCreate">
            Tambah Produk
        </flux:button>
    </div>

    @if ($this->products->isEmpty())
        <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
            <flux:text>Belum ada produk. Tambahkan produk pertama untuk mulai berjualan.</flux:text>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
            <flux:table container:class="overflow-x-auto">
                <flux:table.columns>
                    <flux:table.column>Produk</flux:table.column>
                    <flux:table.column>Harga</flux:table.column>
                    <flux:table.column>Stok</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($this->products as $product)
                        <flux:table.row :key="$product->id">
                            <flux:table.cell>
                                <div class="flex items-center gap-3">
                                    <img
                                        src="{{ $product->imageUrl() }}"
                                        alt="{{ $product->name }}"
                                        class="size-12 rounded-lg object-cover"
                                    >
                                    <span class="font-medium">{{ $product->name }}</span>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ \App\Support\Money::format($product->price) }}</flux:table.cell>
                            <flux:table.cell>{{ $product->stock }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap text-right">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openEdit({{ $product->id }})">
                                    Ubah
                                </flux:button>
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $product->id }})">
                                    Hapus
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif

    <flux:modal wire:model.self="showProductModal" class="md:w-2xl">
        <form wire:submit="save" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editingId === null ? 'Tambah Produk' : 'Ubah Produk' }}</flux:heading>
                <flux:subheading>Isi data produk dengan lengkap.</flux:subheading>
            </div>

            <flux:input wire:model="name" label="Nama Produk" type="text" required />
            <flux:error name="name" />

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <flux:input wire:model="price" label="Harga (Rp)" type="number" min="0" required />
                    <flux:error name="price" />
                </div>
                <div>
                    <flux:input wire:model="stock" label="Stok" type="number" min="0" required />
                    <flux:error name="stock" />
                </div>
            </div>

            <div>
                <flux:textarea wire:model="description" label="Deskripsi" rows="4" required />
                <flux:error name="description" />
            </div>

            <div>
                <flux:input
                    wire:model="image"
                    label="Gambar Produk"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                />
                <flux:error name="image" />
                <flux:text class="mt-1 text-sm">JPG, PNG, atau WebP. Maksimal 2 MB. Kosongkan saat edit untuk mempertahankan gambar lama.</flux:text>

                @if ($image)
                    <img src="{{ $image->temporaryUrl() }}" alt="Pratinjau gambar" class="mt-3 size-24 rounded-lg object-cover">
                @elseif ($this->editingProduct?->image_blob)
                    <img src="{{ $this->editingProduct->imageUrl() }}" alt="Gambar saat ini" class="mt-3 size-24 rounded-lg object-cover">
                @endif
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    Simpan
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model.self="showDeleteModal" class="max-w-lg">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus produk ini?</flux:heading>
                <flux:subheading>
                    Produk akan dihapus dari katalog dan keranjang pengguna. Riwayat pesanan tetap menyimpan nama dan harga produk saat transaksi.
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="delete" wire:loading.attr="disabled">
                    Hapus Produk
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>

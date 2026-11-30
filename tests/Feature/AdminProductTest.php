<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('admins can create a product with an uploaded image', function () {
    $admin = User::factory()->admin()->create();
    $store = Store::factory()->for($admin)->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.products')
        ->call('openCreate')
        ->set('name', 'Produk Uji')
        ->set('price', '50000')
        ->set('stock', '4')
        ->set('description', 'Deskripsi produk uji yang cukup panjang.')
        ->set('image', UploadedFile::fake()->image('produk.jpg', 400, 400))
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::query()->sole();

    expect($product->name)->toBe('Produk Uji')
        ->and($product->store_id)->toBe($store->id)
        ->and($product->image_blob)->not->toBeNull()
        ->and($product->image_mime)->toBe('image/jpeg');
});

test('deleting a product keeps the order history snapshot', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'Produk Lama', 'price' => 50000]);
    $order = Order::factory()->create();
    $item = OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => 'Produk Lama',
        'price' => 50000,
        'qty' => 1,
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.products')
        ->call('confirmDelete', $product->id)
        ->call('delete')
        ->assertHasNoErrors();

    $item->refresh();

    expect(Product::query()->count())->toBe(0)
        ->and($item->product_id)->toBeNull()
        ->and($item->product_name)->toBe('Produk Lama')
        ->and($item->price)->toBe(50000);
});

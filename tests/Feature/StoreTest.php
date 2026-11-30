<?php

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Livewire\Livewire;

test('a logged in user can open a store and see its empty store page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::store-create')
        ->set('name', 'Toko Baru')
        ->set('description', 'Deskripsi toko baru yang cukup jelas.')
        ->call('create')
        ->assertHasNoErrors()
        ->assertRedirect();

    $store = Store::query()->sole();

    expect($store->user_id)->toBe($user->id)
        ->and($store->slug)->toBe('toko-baru');

    $this->actingAs($user)
        ->get(route('stores.show', $store))
        ->assertOk()
        ->assertSee('Toko Baru')
        ->assertSee('Toko ini belum memiliki produk.');
});

test('a user who already owns a store cannot open a second store', function () {
    $user = User::factory()->create();
    $component = Livewire::actingAs($user)->test('pages::store-create');

    $store = Store::factory()->for($user)->create();

    $component
        ->set('name', 'Toko Kedua')
        ->set('description', 'Deskripsi toko kedua yang tidak boleh dibuat.')
        ->call('create');

    expect(Store::query()->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('stores.create'))
        ->assertRedirect(route('stores.show', $store));
});

test('a store page only shows products belonging to that store', function () {
    $storeA = Store::factory()->create(['name' => 'Toko Alpha', 'slug' => 'toko-alpha']);
    $storeB = Store::factory()->create(['name' => 'Toko Beta', 'slug' => 'toko-beta']);

    $productA = Product::factory()->for($storeA)->create(['name' => 'Produk Toko Alpha']);
    Product::factory()->for($storeB)->create(['name' => 'Produk Toko Beta']);

    $this->get(route('stores.show', $storeA))
        ->assertOk()
        ->assertSee('Toko Alpha')
        ->assertSee('Produk Toko Alpha')
        ->assertDontSee('Produk Toko Beta');

    $this->get(route('products.show', $productA))
        ->assertOk()
        ->assertSee('Toko Alpha');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Toko Alpha')
        ->assertSee(route('stores.show', $storeA), escape: false);
});

test('store names must be unique', function () {
    Store::factory()->create(['name' => 'Toko Unik', 'slug' => 'toko-unik']);
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::store-create')
        ->set('name', 'Toko Unik')
        ->set('description', 'Deskripsi toko yang memakai nama yang sudah dipakai.')
        ->call('create')
        ->assertHasErrors(['name']);

    expect(Store::query()->count())->toBe(1);
});

test('guests can visit store pages but must log in to open a store', function () {
    $store = Store::factory()->create(['name' => 'Toko Publik', 'slug' => 'toko-publik']);

    $this->get(route('stores.show', $store))
        ->assertOk()
        ->assertSee('Toko Publik');

    $this->get(route('stores.create'))
        ->assertRedirect(route('login'));
});

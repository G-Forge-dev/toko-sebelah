<?php

namespace Database\Seeders;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@tokosebelah.test'],
            [
                'name' => 'Admin Toko Sebelah',
                'password' => 'password',
                'role' => 'admin',
            ],
        );
        $admin->forceFill(['email_verified_at' => now()])->save();

        $user = User::updateOrCreate(
            ['email' => 'user@tokosebelah.test'],
            [
                'name' => 'Pelanggan Demo',
                'password' => 'password',
                'role' => 'user',
            ],
        );
        $user->forceFill(['email_verified_at' => now()])->save();

        $seller = User::updateOrCreate(
            ['email' => 'seller@tokosebelah.test'],
            [
                'name' => 'Penjual Demo',
                'password' => 'password',
                'role' => 'user',
            ],
        );
        $seller->forceFill(['email_verified_at' => now()])->save();

        $officialStore = Store::updateOrCreate(
            ['slug' => 'toko-sebelah'],
            [
                'user_id' => $admin->id,
                'name' => 'Toko Sebelah',
                'description' => 'Toko resmi Toko Sebelah. Menyediakan kaos, tumbler, topi, dan hoodie pilihan untuk kebutuhan harian.',
                'is_active' => true,
            ],
        );

        $sellerStore = Store::updateOrCreate(
            ['slug' => 'kedai-kanvas'],
            [
                'user_id' => $seller->id,
                'name' => 'Kedai Kanvas',
                'description' => 'Toko milik Penjual Demo. Menjual tas kanvas, dompet, gelang kulit, dan stiker vinyl buatan lokal.',
                'is_active' => true,
            ],
        );

        if (Product::query()->count() > 0) {
            return;
        }

        $products = collect([
            [
                'store_id' => $officialStore->id,
                'name' => 'Kaos Combed 30s',
                'price' => 85000,
                'stock' => 24,
                'description' => 'Kaos katun combed 30s dengan potongan santai. Bahan adem, jahitan rapi, dan nyaman dipakai harian.',
                'image' => 'kaos-combed.jpg',
            ],
            [
                'store_id' => $officialStore->id,
                'name' => 'Tumbler Stainless 500ml',
                'price' => 120000,
                'stock' => 15,
                'description' => 'Tumbler stainless steel 500 ml dengan tutup rapat. Menjaga minuman tetap panas atau dingin saat bepergian.',
                'image' => 'tumbler-stainless.jpg',
            ],
            [
                'store_id' => $sellerStore->id,
                'name' => 'Tote Bag Kanvas',
                'price' => 65000,
                'stock' => 30,
                'description' => 'Tote bag kanvas tebal dengan tali kuat. Cukup luas untuk laptop, buku, dan belanja harian.',
                'image' => 'tote-bag-kanvas.jpg',
            ],
            [
                'store_id' => $officialStore->id,
                'name' => 'Topi Baseball Classic',
                'price' => 75000,
                'stock' => 0,
                'description' => 'Topi baseball klasik dengan strap belakang yang bisa disesuaikan. Cocok untuk melengkapi gaya kasual.',
                'image' => 'topi-baseball.jpg',
            ],
            [
                'store_id' => $sellerStore->id,
                'name' => 'Dompet Kanvas Mini',
                'price' => 45000,
                'stock' => 12,
                'description' => 'Dompet kanvas mini dengan resleting dan beberapa slot kartu. Ringkas dibawa di kantong atau tas kecil.',
                'image' => 'dompet-kanvas.jpg',
            ],
            [
                'store_id' => $sellerStore->id,
                'name' => 'Gelang Tali Kulit',
                'price' => 25000,
                'stock' => 50,
                'description' => 'Gelang dari tali kulit asli dengan pengunci logam. Tampil sederhana dan cocok dipakai setiap hari.',
                'image' => 'gelang-kulit.jpg',
            ],
            [
                'store_id' => $officialStore->id,
                'name' => 'Hoodie Fleece Navy',
                'price' => 150000,
                'stock' => 8,
                'description' => 'Hoodie fleece tebal berwarna navy dengan kantong kanguru. Hangat dan nyaman untuk cuaca dingin.',
                'image' => 'hoodie-fleece.jpg',
            ],
            [
                'store_id' => $sellerStore->id,
                'name' => 'Stiker Vinyl Pack',
                'price' => 30000,
                'stock' => 0,
                'description' => 'Paket berisi 10 stiker vinyl tahan air dengan desain lokal. Bisa ditempel di laptop, botol, atau helm.',
                'image' => 'stiker-vinyl.jpg',
            ],
        ])->map(function (array $data): Product {
            return Product::create([
                'store_id' => $data['store_id'],
                'name' => $data['name'],
                'price' => $data['price'],
                'stock' => $data['stock'],
                'description' => $data['description'],
                'image_blob' => file_get_contents(database_path('seeders/products/'.$data['image'])),
                'image_mime' => 'image/jpeg',
            ]);
        });

        CartItem::create(['user_id' => $user->id, 'product_id' => $products[0]->id, 'qty' => 2]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $products[1]->id, 'qty' => 1]);

        $seededOrders = [
            [
                'status' => 'pending',
                'days_ago' => 0,
                'items' => [[$products[2], 1]],
                'payment_type' => null,
            ],
            [
                'status' => 'paid',
                'days_ago' => 1,
                'items' => [[$products[1], 1]],
                'payment_type' => 'credit_card',
            ],
            [
                'status' => 'shipped',
                'days_ago' => 3,
                'items' => [[$products[0], 2]],
                'payment_type' => 'gopay',
            ],
            [
                'status' => 'completed',
                'days_ago' => 7,
                'items' => [[$products[4], 1], [$products[5], 2]],
                'payment_type' => 'bank_transfer',
            ],
        ];

        $shippingCost = (int) config('shop.shipping_flat_cost');

        foreach ($seededOrders as $index => $data) {
            $subtotal = collect($data['items'])->sum(fn (array $item): int => $item[0]->price * $item[1]);
            $createdAt = now()->subDays($data['days_ago']);

            $order = Order::create([
                'code' => 'INV-'.$createdAt->format('Ymd').'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'user_id' => $user->id,
                'receiver_name' => $user->name,
                'phone' => '081234567890',
                'address' => 'Jl. Melati No. 12, RT 03/RW 05',
                'city' => 'Bandung',
                'postal_code' => '40123',
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total' => $subtotal + $shippingCost,
                'status' => $data['status'],
                'midtrans_transaction_id' => $data['payment_type'] === null ? null : 'demo-transaction-'.$index,
                'payment_type' => $data['payment_type'],
            ]);

            $order->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();

            foreach ($data['items'] as [$product, $qty]) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'qty' => $qty,
                ]);
            }
        }
    }
}

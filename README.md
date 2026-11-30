# Toko Sebelah

Toko Sebelah adalah toko online demo yang dibangun dengan Laravel 13, Livewire 4, dan Flux. Pengunjung dapat melihat katalog dari beberapa toko, membuka toko sendiri, memasukkan produk ke keranjang, checkout dengan alamat pengiriman, lalu membayar melalui **Midtrans Snap sandbox**. Satu pembayaran dapat berisi paket dari beberapa toko sekaligus. Status pesanan hanya berubah lewat **webhook Midtrans** yang diverifikasi dengan signature, bukan lewat callback browser. Admin dapat mengelola produk beserta gambar dan memproses pesanan sesuai alur status.

**Live demo:** <https://toko-sebelah.onrender.com> — ganti dengan URL Render setelah deployment.

## Screenshot

| Katalog | Keranjang |
| --- | --- |
| ![Katalog](docs/screenshots/catalog.png) | ![Keranjang](docs/screenshots/cart.png) |

| Checkout | Detail pembelian |
| --- | --- |
| ![Checkout](docs/screenshots/checkout.png) | ![Detail pembelian](docs/screenshots/order-detail.png) |

| Panel admin pesanan | Modal produk admin |
| --- | --- |
| ![Admin pesanan](docs/screenshots/admin-orders.png) | ![Modal produk](docs/screenshots/admin-product-modal.png) |

| Halaman toko |
| --- |
| ![Halaman toko](docs/screenshots/store-page.png) |

| Snap sandbox |
| --- |
| ![Snap sandbox](docs/screenshots/snap-sandbox.png) |

> Screenshot Snap sandbox masih berupa placeholder. Ganti `docs/screenshots/snap-sandbox.png` setelah mengisi kredensial Midtrans sandbox dan membuka modal pembayaran. Tampilan mobile 360px tersedia di [`docs/screenshots/catalog-mobile.png`](docs/screenshots/catalog-mobile.png) dan tablet 768px di [`docs/screenshots/catalog-tablet.png`](docs/screenshots/catalog-tablet.png).

## Fitur

- Katalog dan detail produk dengan gambar yang disimpan sebagai blob di database.
- Halaman toko publik dan flow "Buka Toko" untuk user login; setiap produk terhubung ke satu toko.
- Keranjang permanen per akun; guest diarahkan ke login sebelum berbelanja.
- Checkout atomik: stok, satu payment, pesanan per toko, snapshot item, dan pengosongan keranjang dalam satu transaksi database.
- Pembayaran Midtrans Snap sandbox dengan Snap token yang dibuat di server.
- Webhook Midtrans dengan verifikasi signature SHA-512, pengecekan nominal, dan status payment + semua pesanan per toko yang idempotent.
- Pengembalian stok otomatis saat pembayaran `expire` atau `cancel`.
- Halaman pembelian user dengan detail paket per toko dan panel admin untuk CRUD produk serta pemrosesan paket.
- Upload gambar produk ke database (`bytea` di PostgreSQL, `BLOB` di SQLite).
- Snapshot nama dan harga produk di `order_items`, sehingga riwayat pesanan tidak berubah saat produk diubah atau dihapus.
- Seeder idempoten dan akun demo siap pakai.

## Stack

- Laravel 13 (PHP 8.3+)
- Livewire 4 + Flux
- Tailwind CSS 4
- Midtrans Snap sandbox (`midtrans/midtrans-php`)
- SQLite untuk development, Neon PostgreSQL untuk production
- Session, cache, dan queue memakai driver database bawaan; tidak ada worker/queue dan tidak ada email transaksional

## Akun Demo

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Admin | `admin@tokosebelah.test` | `password` |
| User | `user@tokosebelah.test` | `password` |
| Penjual | `seller@tokosebelah.test` | `password` |

Akun user sudah memiliki 2 item keranjang campuran dua toko dan 2 pembelian contoh berisi 4 paket dari 2 toko, dengan status `pending`, `paid`, dan `shipped`. Akun penjual memiliki toko **Kedai Kanvas**.

Kartu uji Midtrans sandbox:

- Nomor kartu: `4811 1111 1111 1114`
- CVV: `123`
- Masa berlaku: gunakan tanggal di masa depan
- OTP sandbox (jika diminta): `112233`

## Menjalankan Secara Lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20+, dan SQLite.

```bash
git clone <url-repo> toko-sebelah
cd toko-sebelah
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
composer run dev
```

Buka `http://localhost:8000`.

### Mengisi kredensial Midtrans sandbox

1. Daftar/masuk ke [Midtrans Sandbox](https://dashboard.sandbox.midtrans.com/), pastikan environment berada di **Sandbox**.
2. Buka **Settings → Access Keys**.
3. Generate **Server Key** (hanya ditampilkan sekali), lalu catat **Client Key** dan **Signature Secret Key**. Server Key dan Signature Secret Key adalah dua kunci berbeda.
4. Isi `.env`:

```env
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
MIDTRANS_SIGNATURE_SECRET_KEY=xxxxxxxx
MIDTRANS_IS_PRODUCTION=false
```

5. Untuk menerima webhook saat development, buka akses publik ke aplikasi lokal (misalnya dengan ngrok) dan isi **Payment Notification URL** di dashboard Midtrans menjadi `https://<alamat-publik>/payments/midtrans/notification`.
6. Jalankan ulang server setelah mengubah `.env` (`composer run dev`).

**Catatan signature:** sejak perubahan Midtrans 28 Oktober 2026, signature notifikasi dihitung dengan **Signature Secret Key**, bukan Server Key:

```text
sha512(order_id + status_code + gross_amount + SignatureSecretKey)
```

Aplikasi menghitung signature tersebut secara manual dengan `hash()` dan `hash_equals()`. Nilai `gross_amount` diverifikasi persis seperti string yang diterima, lalu dibandingkan sebagai angka dengan `payments.total`.

## Testing

```bash
composer test
```

Perintah tersebut menjalankan Pint, Larastan, dan Pest. Seluruh panggilan API Midtrans di test di-mock; test tidak pernah menghubungi Midtrans.

Test mencakup checkout sukses, rollback stok, dua checkout yang bersaing untuk stok terakhir, webhook signature salah, settlement ganda, expire dengan pengembalian stok yang idempotent, transisi status admin, otorisasi admin/pesanan, dan aturan keranjang.

## Deploy: Render + Neon + Midtrans Sandbox

### 1. Neon

1. Buat project PostgreSQL di [Neon](https://neon.tech).
2. Salin connection string dan tambahkan `?sslmode=require` bila belum ada.
3. Simpan string tersebut untuk environment variable `DATABASE_URL` di Render.

### 2. Render

1. Push repository ke GitHub.
2. Di Render, pilih **New → Web Service**, hubungkan repo, pilih runtime **Docker**, region **Singapore**, dan free plan.
3. Set environment variable:

| Key | Value |
| --- | --- |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<nama-service>.onrender.com` |
| `APP_LOCALE` | `id` |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `DB_CONNECTION` | `pgsql` |
| `DATABASE_URL` | connection string Neon |
| `MIDTRANS_SERVER_KEY` | server key sandbox |
| `MIDTRANS_CLIENT_KEY` | client key sandbox |
| `MIDTRANS_SIGNATURE_SECRET_KEY` | signature secret key sandbox |
| `MIDTRANS_IS_PRODUCTION` | `false` |
| `SHIPPING_FLAT_COST` | `10000` |

4. Deploy. Container akan menjalankan `composer install --no-dev`, cache konfigurasi/route/view, `migrate --force`, lalu `db:seed --force`. Seeder aman dijalankan berulang dan tidak menduplikasi data.
5. Di dashboard Midtrans, set **Payment Notification URL** ke:

```text
https://<nama-service>.onrender.com/payments/midtrans/notification
```

### 3. Verifikasi alur production

1. Login sebagai `user@tokosebelah.test`.
2. Tambah produk ke keranjang, checkout, dan buka Snap sandbox.
3. Bayar dengan kartu uji `4811 1111 1111 1114`, CVV `123`.
4. Tunggu status pesanan berubah menjadi **Dibayar** lewat webhook (cek menu notification di dashboard Midtrans).
5. Login sebagai admin, tandai pesanan **Dikirim**, lalu **Selesai**.
6. Kirim ulang notifikasi yang sama dari dashboard Midtrans; status dan stok tidak boleh berubah dua kali.

## Struktur Penting

- `app/Actions/CreateOrder.php` — transaksi atomik stok + order + snapshot + pengosongan keranjang.
- `app/Actions/UpdatePaymentStatus.php` — penerapan status webhook ke payment dan semua pesanan per toko, plus pengembalian stok yang idempotent.
- `app/Http/Controllers/MidtransNotificationController.php` — verifikasi signature dan pemetaan status Midtrans.
- `app/Services/MidtransService.php` — pembuatan Snap token di server.
- `resources/views/pages/` — halaman Livewire: katalog, produk, keranjang, checkout, pesanan, dan admin.
- `database/seeders/products/` — gambar produk contoh yang disimpan sebagai blob saat seeding.

## Di Luar Scope

Kategori/filter/search, diskon/kupon/poin, pembayaran production, pembatalan manual, notifikasi email, integrasi ongkir eksternal, multi-vendor, wishlist, ulasan, REST API, export laporan, dark mode, multi-bahasa, dan update stok real-time antar-browser tidak dibangun.

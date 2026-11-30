# PRD — Toko Sebelah: Toko Online + Payment Midtrans

**Versi:** 1.0 · **Status:** siap dibangun
**Template terverifikasi:** repo `laravel/livewire-starter-kit` di `/home/owner/dev/projects/toko-sebelah` — Laravel 13, Livewire 4, Flux 2, Fortify, Pest/Pint/Larastan/Boost, SQLite default.
**Posisi:** projek #4 dari 5 projek portofolio Laravel. Level: sedang–susah.
**Skill yang didemonstrasikan:** transaksi database, payment gateway, webhook, upload gambar.

---

## 1. Ringkasan

Toko Sebelah adalah toko online demo dengan pembayaran nyata lewat **Midtrans Snap sandbox**. User login, mengisi keranjang, checkout dengan alamat pengiriman, membayar via Snap, dan status pesanan berubah **via webhook** — bukan via browser. Admin mengelola produk (lengkap dengan upload gambar) dan memproses pesanan sesuai alur status.

Target penikmat: recruiter junior/mid Laravel. Aplikasi live di Render, database Neon, akun demo tersedia, README menjelaskan cara mencoba pembayaran sandbox.

## 2. Instruksi untuk AI Agent

- Repo **sudah ada** — jangan membuat ulang. Dependency baru yang diizinkan **hanya `midtrans/midtrans-php`** (SDK resmi Midtrans; verifikasi kompatibilitas PHP 8.3+ saat instal — kalau bermasalah, kabari pemilik sebelum memutuskan fallback HTTP manual). SDK dipakai **hanya untuk pembuatan Snap token** (Basic Auth dengan Server Key). **Verifikasi signature webhook dihitung manual** — `hash('sha512', ...)` + `hash_equals` memakai env `MIDTRANS_SIGNATURE_SECRET_KEY` — jangan bergantung pada fungsi verifikasi bawaan SDK, yang mungkin masih memakai Server Key (perilaku lama sebelum 28 Oktober 2026).
- **Ikuti `AGENTS.md` repo**: aktifkan skill domain yang relevan sebelum bekerja di domain itu; `search-docs` sebelum memakai API spesifik versi (Livewire 4 baru — jangan mengarang sintaks); `vendor/bin/pint --dirty --format agent` setelah edit PHP; test via `composer test`.
- Livewire menurut aturan repo: **state di server, validasi + otorisasi di action** seperti HTTP request biasa.
- Fitur **passkeys bawaan starter kit dibiarkan apa adanya** — bukan scope PRD.
- Auth **sudah berfungsi** (Fortify + halaman Livewire). Tugasmu: nonaktifkan **email verification** (tanpa layanan mail, register harus langsung bisa login), hapus view/route `welcome` + `dashboard` bawaan, terjemahkan halaman auth ke Bahasa Indonesia.
- Set `.env`: `APP_NAME="Toko Sebelah"`, `APP_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`.
- Semua UI dalam **Bahasa Indonesia**. Uang ditampilkan `Rp 50.000` (helper format), tanggal format Indonesia.
- **Jangan menambah fitur di luar scope** (bagian 17).
- Keputusan ambigu besar → tanya pemilik; hal kecil → putuskan sendiri dan catat di commit message.

## 3. Stack Teknologi (terkunci)

| Komponen | Keputusan |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) — sesuai repo |
| Auth | Fortify (bawaan), email verification dimatikan, passkeys dibiarkan |
| UI interaktif | Livewire 4 + **Flux** (bawaan repo) |
| Payment | **Midtrans Snap sandbox** via SDK `midtrans/midtrans-php` |
| CSS | Tailwind 4 (bawaan) |
| DB development | **SQLite** (default repo) |
| DB produksi | **Neon PostgreSQL** (free tier) |
| Session/cache | Default repo: `database` driver — pertahankan |
| Mail / queue | **Tidak dipakai** — tanpa notifikasi email, tanpa worker; deploy paling ringan dari empat projek (tanpa supervisor) |
| Deployment | Render Web Service (free, runtime Docker) |
| Layanan eksternal | Render + Neon + Midtrans sandbox |

## 4. Keputusan Arsitektur & Rasional

1. **Keranjang DB per user** (keputusan pemilik): guest tidak bisa menambah ke keranjang — tombol mengarahkan login. Imbalan: keranjang permanen per akun, tanpa merge logic session↔DB, tabel sederhana.
2. **Gambar produk = blob di database** — disk Render ephemeral (file hilang tiap deploy); tanpa storage pihak ketiga; disajikan via route image.
3. **Harga = integer rupiah** (tanpa sen) — konsisten untuk tampilan dan `gross_amount` Midtrans.
4. **Checkout = satu DB transaction atomik**: per item, `UPDATE products SET stock = stock - qty WHERE id = ? AND stock >= qty`; 0 baris terpengaruh → rollback semuanya + pesan ramah. Snapshot nama & harga masuk `order_items`, keranjang dikosongkan, order dibuat berstatus `pending` — semua atau tidak sama sekali.
5. **Status pesanan = state machine**: `pending → paid | failed | expired` (via webhook); `paid → shipped`; `shipped → completed` (admin). Transisi lain ditolak di server. Status guard inilah yang sekaligus membuat **webhook idempotent**: notifikasi ulang untuk status yang sudah tercapai → no-op, balas 200.
6. **Webhook = satu-satunya jalur perubahan status pembayaran.** Halaman "Pesanan Saya" hanya MEMBACA status dari DB — callback client (Snap onFinish) hanya redirect, tidak dipercaya.
7. **Verifikasi signature webhook wajib**: `sha512(order_id + status_code + gross_amount + SignatureSecretKey)` — sejak perubahan Midtrans **28 Oktober 2026**, signature dihitung dengan **Signature Secret Key** (kunci terpisah), bukan lagi Server Key. `gross_amount` dibandingkan sebagai angka dan harus sama dengan `order.total`.
8. **Snapshot di order_items**: nama + harga disimpan saat transaksi, `product_id` **nullable ON DELETE SET NULL** — riwayat pesanan selamat dari perubahan/hapus produk.
9. **Stok dikembalikan** saat webhook menyatakan `expire`/`cancel` — pesanan yang ditinggalkan di Snap tidak membusukkan stok demo.
10. **Test wajib** — logika transaksi + webhook adalah bagian paling kritis di seluruh portofolio ini (bagian 13).

## 5. Peran Pengguna

| Peran | Kemampuan |
|---|---|
| Guest | Lihat katalog & detail produk; aksi belanja → diarahkan login |
| User | Semua guest + keranjang, checkout, bayar, lihat pesanan sendiri |
| Admin | Semua user + CRUD produk (upload gambar), kelola pesanan (ubah status sesuai alur) |

Role global di `users.role`: `'user'` (default) / `'admin'`, via migrasi baru + middleware `role:admin`. Non-admin membuka area admin → **403**.

## 6. Skema Database

### users
Default starter kit **plus**:

| Kolom | Tipe | Catatan |
|---|---|---|
| role | varchar(20), NOT NULL, default `'user'` | nilai: `user`, `admin` |

### products

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK auto increment | |
| name | varchar(255) NOT NULL | |
| price | integer NOT NULL | rupiah, min 0 |
| stock | integer NOT NULL, default 0 | |
| description | text NOT NULL | |
| image_blob | blob NULL | bytea di Postgres, BLOB di SQLite |
| image_mime | varchar(100) NULL | |
| created_at, updated_at | timestamp | |

### cart_items

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK auto increment | |
| user_id | bigint FK → users, **ON DELETE CASCADE** | |
| product_id | bigint FK → products, **ON DELETE CASCADE** | |
| qty | integer NOT NULL, default 1 | |
| created_at, updated_at | timestamp | |
| — | **UNIQUE (user_id, product_id)** | satu baris per produk per user; nambah qty, bukan baris baru |

### orders

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK auto increment | |
| code | varchar(30) NOT NULL **UNIQUE** | format `INV-YYYYMMDD-XXXX`, mudah dibaca, dijamin unik |
| user_id | bigint FK → users, **ON DELETE CASCADE** | |
| receiver_name | varchar(100) NOT NULL | |
| phone | varchar(20) NOT NULL | |
| address | varchar(300) NOT NULL | |
| city | varchar(100) NOT NULL | |
| postal_code | varchar(10) NOT NULL | |
| subtotal | integer NOT NULL | |
| shipping_cost | integer NOT NULL | ongkir flat |
| total | integer NOT NULL | subtotal + ongkir; dipakai sebagai `gross_amount` |
| status | varchar(20) NOT NULL, default `'pending'` | `pending`, `paid`, `shipped`, `completed`, `failed`, `expired` |
| midtrans_transaction_id | varchar(100) NULL | terisi dari webhook |
| payment_type | varchar(50) NULL | mis. `credit_card`, `gopay` |
| created_at, updated_at | timestamp | |

### order_items

| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint PK auto increment | |
| order_id | bigint FK → orders, **ON DELETE CASCADE** | |
| product_id | bigint NULL FK → products, **ON DELETE SET NULL** | boleh NULL kalau produk dihapus |
| product_name | varchar(255) NOT NULL | **snapshot** saat transaksi |
| price | integer NOT NULL | **snapshot** harga saat transaksi |
| qty | integer NOT NULL | |
| created_at, updated_at | timestamp | |

### Relasi Eloquent

- `User hasMany CartItem` · `User hasMany Order` · `Product hasMany CartItem` · `Order hasMany OrderItem` · `Order belongsTo User` · `OrderItem belongsTo Product` (nullable)
- Semua model `$fillable`; buat factory (`Product`, `Order` + items, `CartItem`) untuk test.

## 7. Route

| Method | URI | Aksi | Middleware |
|---|---|---|---|
| GET | `/` | Katalog: grid produk | — |
| GET | `/products/{product}` | Detail produk | — |
| GET | `/products/{product}/image` | Response blob gambar | — |
| GET | `/cart` | Keranjang | `auth` |
| GET | `/checkout` | Form checkout | `auth` |
| GET | `/orders` | Pesanan saya | `auth` |
| GET | `/orders/{order}` | Detail pesanan | `auth` + milik sendiri |
| GET | `/admin` | Kelola produk | `auth` + `role:admin` |
| GET | `/admin/orders` | Kelola pesanan | `auth` + `role:admin` |
| POST | `/payments/midtrans/notification` | **Webhook Midtrans** — publik, **CSRF dikecualikan** (bootstrap/app.php) | — |
| — | `/login`, `/register`, `/logout`, `/settings/*` | Bawaan starter kit | sesuai bawaan |

Semua interaksi lain (tambah keranjang, qty, hapus item, submit checkout, CRUD admin, ubah status admin) via **action Livewire**. Webhook adalah controller biasa (bukan Livewire). View/route `welcome` + `dashboard` bawaan dihapus.

## 8. Halaman & UI (Livewire + Flux)

**Katalog (`/`)**
- Navbar: logo "Toko Sebelah", ikon keranjang + badge jumlah item (hanya untuk user login; guest lihat link "Masuk")
- Grid kartu produk: gambar (via route image, fallback `public/images/product-placeholder.svg`), nama, harga, badge "Stok Habis" bila `stock = 0`
- Footer satu baris

**Detail produk (`/products/{product}`)**
- Gambar besar, nama, harga, stok, deskripsi, tombol "Tambah ke Keranjang"
- Guest klik → redirect login dengan pesan; `stock = 0` → tombol disabled

**Keranjang (`/cart`)**
- Daftar item: gambar mini, nama, harga, qty stepper (Flux), hapus
- Ringkasan: subtotal, ongkir flat, total; tombol "Checkout"
- Produk dengan stok berkurang → peringatan inline "stok tersisa X"

**Checkout (`/checkout`)**
- Form: nama penerima, telepon, alamat, kota, kode pos + ringkasan pesanan
- Submit → action Livewire membuat order (transaction, bagian 4.4) → dapat Snap token dari API Midtrans (server key) → `window.snap.pay(token)`
- Script `snap.js` sandbox dimuat dengan **client key** (server key TIDAK PERNAH ke client)
- Snap `onError`/redirect → kembali ke detail pesanan dengan pesan yang sesuai

**Pesanan saya (`/orders`) & detail (`/orders/{order}`)**
- Daftar: kode, tanggal, total, badge status
- Detail: item (snapshot), alamat, total, `payment_type` bila ada

**Admin (`/admin` produk, `/admin/orders` pesanan)**
- Produk: tabel (gambar mini, nama, harga, stok) + tombol "Tambah Produk" → Flux modal dengan upload gambar (Livewire `WithFileUploads`, preview, opsional saat edit) + hapus dengan konfirmasi
- Pesanan: tabel (kode, pembeli, total, badge status, tombol aksi **sesuai status**: `paid` → "Tandai Dikirim", `shipped` → "Tandai Selesai"; aksi lain tidak muncul)

**Umum**
- Halaman auth bawaan diterjemahkan ke Bahasa Indonesia
- Responsive: uji 360px, 768px, 1280px

## 9. Aturan Bisnis

1. Guest tidak bisa menambah ke keranjang → diarahkan login dengan pesan.
2. Tambah ke keranjang: qty total di keranjang tidak boleh melebihi stok; produk sudah ada di keranjang → qty bertambah (bukan baris baru).
3. **Checkout atomik** (bagian 4.4): gagal satu item → rollback total, pesan ramah "Stok berubah, keranjang telah dikoreksi", dan qty keranjang dikoreksi ke stok tersisa.
4. Snap token dibuat **server-side** untuk order yang baru dibuat; total yang dikirim = `order.total` (integer rupiah).
5. **Webhook**: verifikasi signature → order harus ada → `gross_amount` == `order.total` → map status: `settlement`/`capture` → `paid`; `deny`/`cancel` → `failed`; `expire` → `expired`; `pending` → tetap. **Hanya transisi dari `pending`** (idempotent). Simpan `midtrans_transaction_id` + `payment_type`. `failed`/`expired` → **stok dikembalikan** per item. *Shortcut: `fraud_status` tidak dibedakan (demo sandbox); bedakan bila naik ke produksi nyata.*
6. **Transisi admin hanya**: `paid → shipped`, `shipped → completed`; ditolak di server kalau tidak sesuai.
7. User hanya melihat pesanan miliknya → selain itu **403**; admin melihat semua.
8. Ongkir flat dari config (env `SHIPPING_FLAT_COST`, default 10000).
9. Snapshot: mengubah harga produk tidak mengubah pesanan lama.
10. Hapus produk → cart_items ikut terhapus (cascade), order_items bertahan (SET NULL + snapshot). Konfirmasi di UI menjelaskan hal ini.

## 10. Validasi

**Produk (admin):** `name` required, max 255 · `price` required, integer, min 0 · `stock` required, integer, min 0 · `description` required, min 10, max 2000 · `image` nullable, image, mimes jpg/jpeg/png/webp, max 2048 KB (opsional saat edit).
**Keranjang (action):** `qty` integer 1–99; total di keranjang ≤ stok (cek di action, bukan rule statis).
**Checkout:** `receiver_name` required, max 100 · `phone` required, max 20 · `address` required, min 10, max 300 · `city` required, max 100 · `postal_code` required, max 10.
**Webhook:** signature dihitung dari nilai **persis seperti diterima** — `sha512(order_id + status_code + gross_amount + MIDTRANS_SIGNATURE_SECRET_KEY)` dengan `gross_amount` sebagai string aslinya (mis. `115000.00`, **jangan di-cast dulu**), lalu bandingkan dengan `hash_equals`; order harus ada; barulah `gross_amount` dibandingkan sebagai angka dengan `order.total`.

## 11. Keamanan

- Setiap action Livewire **meng-authorize di server**, bukan hanya menyembunyikan tombol di UI
- Mass assignment: `$fillable` di semua model
- Webhook: signature adalah satu-satunya "auth" — tanpa cocok → tolak. Route ini **satu-satunya** pengecualian CSRF
- `MIDTRANS_SERVER_KEY` dan `MIDTRANS_SIGNATURE_SECRET_KEY` hanya di env server; client hanya menerima `MIDTRANS_CLIENT_KEY` via snap.js
- Produksi memaksa HTTPS: `AppServiceProvider::boot()` — `if (env('APP_ENV') === 'production') $url->forceScheme('https');`
- `APP_DEBUG=false` di produksi
- Lulus `composer test` (Pint + Larastan + Pest)

## 12. Seed Data & Akun Demo

**Akun demo (tercantum di README, `email_verified_at` terisi):**
- `admin@tokosebelah.test` / `password` — admin
- `user@tokosebelah.test` / `password` — user biasa

**Data seed:**
- 8 produk bergaya "toko sebelah" (kaos combed, tumbler stainless, tote bag kanvas, topi baseball, dll.), harga Rp 25.000–150.000, stok bervariasi termasuk 1–2 produk stok 0
- Gambar: 8 placeholder jpg kecil (±30–60 KB) di-commit di `database/seeders/products/`, seeder membacanya sebagai blob
- Keranjang `user@`: 2 item; 4 pesanan dengan status `pending`, `paid`, `shipped`, `completed` lengkap dengan order_items snapshot — panel admin langsung hidup
- **Seeder idempoten** (`db:seed --force` aman berulang): cek `Product::count() > 0` → skip

## 13. Test Wajib (Pest)

Feature test via endpoint/action, pakai factory. **Semua panggilan API Midtrans di test HARUS di-mock** — jangan pernah memanggil API Midtrans dari test:

1. Checkout sukses: stok berkurang tepat, `order_items` berisi snapshot nama+harga, keranjang kosong, status `pending`
2. Checkout dengan stok kurang di salah satu item → rollback total: order tidak tercipta, stok produk lain tidak berubah
3. Dua checkout bersaing untuk stok terakhir 1 → hanya satu berhasil, satunya error ramah (uji sekuensial)
4. Webhook: signature salah → ditolak; `settlement` valid → status `paid` + `midtrans_transaction_id` terisi; **dikirim dua kali → tetap `paid`, tanpa efek ganda**
5. Webhook `expire` → status `expired` + stok dikembalikan; **dikirim dua kali → stok tidak dobel kembali**
6. Transisi admin: `shipped` pada pesanan `pending` → ditolak; `paid → shipped → completed` berhasil
7. Otorisasi: user biasa buka `/admin` → **403**; user buka order orang lain → **403**
8. Keranjang: produk sama ditambah dua kali → qty bertambah; qty melebihi stok → ditolak; guest → redirect login

## 14. Deployment ke Render + Neon + Midtrans Sandbox

1. Push repo ke GitHub.
2. **Neon**: buat project → salin connection string (tambah `?sslmode=require` bila belum ada). *Jika tools MCP Neon/Render tersedia di lingkungan agen, boleh dipakai; kalau tidak, via dashboard.*
3. **Midtrans**: daftar akun sandbox gratis → pastikan environment dropdown di **Sandbox** → Settings → **Access Keys**: **generate Server Key** (dibuat manual dan **hanya ditampilkan sekali** — simpan segera), catat **Client Key** dan **Signature Secret Key** (klik ikon mata; dua kunci ini perannya berbeda) → set **Payment Notification URL** ke `https://<nama-service>.onrender.com/payments/midtrans/notification`.
4. **Render** → New → Web Service → repo → runtime **Docker** → region Singapore → free plan.
5. Environment variables:

| Key | Value |
|---|---|
| `APP_KEY` | output `php artisan key:generate --show` lokal |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_URL` | `https://<nama-service>.onrender.com` |
| `APP_LOCALE` | `id` |
| `DB_CONNECTION` / `DATABASE_URL` | `pgsql` / connection string Neon |
| `MIDTRANS_SERVER_KEY` | sandbox server key (hasil generate manual) |
| `MIDTRANS_CLIENT_KEY` | sandbox client key |
| `MIDTRANS_SIGNATURE_SECRET_KEY` | sandbox signature secret key — verifikasi webhook |
| `MIDTRANS_IS_PRODUCTION` | `false` |
| `SHIPPING_FLAT_COST` | `10000` |

6. **Docker (mengikat):** satu container NGINX + PHP-FPM dengan `pdo_pgsql` (pola `github.com/render-examples/php-laravel-docker`); document root `public/`; listen di env `PORT`; build asset di stage Node (`npm ci && npm run build`); startup script: `composer install --no-dev --optimize-autoloader` → `config:cache` → `route:cache` → `view:cache` → `migrate --force` → `db:seed --force` → start web server. **Tanpa supervisor/queue worker** (tidak dibutuhkan di projek ini). `.dockerignore`: `vendor/`, `node_modules/`, `.env`, `database/database.sqlite`, `.git/`.

**Verifikasi pasca-deploy:** login user demo → tambah produk ke keranjang → checkout → Snap sandbox terbuka → bayar dengan kartu uji Midtrans (mis. `4811 1111 1111 1114`, CVV `123`) → halaman pesanan berubah `paid` **via webhook** (cek dashboard Midtrans: notification terkirim) → admin menandai dikirim → completed. Kirim notifikasi yang sama dua kali dari dashboard Midtrans → status dan stok tidak berubah ganda.

## 15. README Requirements

1. Nama + satu paragraf deskripsi + link live Render
2. Screenshot: katalog, keranjang/checkout, modal Snap sandbox terbuka, panel admin pesanan
3. Daftar fitur
4. Stack: Laravel 13, Livewire 4 + Flux, Tailwind 4, Midtrans Snap (sandbox), SQLite (dev) / Neon PostgreSQL (prod)
5. Akun demo (bagian 12) + kartu uji Midtrans
6. Cara install lokal: clone → `composer install` → `cp .env.example .env` → `php artisan key:generate` → `php artisan migrate --seed` → `npm install` → `npm run build` → `composer run dev` — termasuk cara mengisi `MIDTRANS_*` keys sandbox
7. Catatan deploy: Render + Neon + set Payment Notification URL di Midtrans

## 16. Kriteria Penerimaan (QA Checklist)

- [ ] `composer test` hijau (Pint + Larastan + Pest)
- [ ] Register → langsung login → tambah 2 produk ke keranjang → checkout → Snap sandbox terbuka → bayar sukses → status `paid` **via webhook**
- [ ] Notifikasi settlement yang sama dikirim dua kali → tanpa efek ganda (status & stok tetap)
- [ ] Dua tab checkout stok terakhir 1 → hanya satu berhasil, stok tidak minus
- [ ] Stok habis → tombol disabled + badge; qty keranjang melebihi stok → dikoreksi dengan pesan ramah saat checkout
- [ ] Admin: CRUD produk + upload gambar tampil; `paid → shipped → completed` bekerja; aksi tidak sah tidak muncul/tidak berpengaruh
- [ ] User biasa buka `/admin` → **403**; user buka order orang lain → **403**
- [ ] Ubah harga produk → pesanan lama tetap menampilkan harga lama (snapshot)
- [ ] Responsive 360px, 768px, 1280px
- [ ] **Di Render + Neon + Midtrans sandbox:** alur penuh via HTTPS dengan akun demo
- [ ] README lengkap sesuai bagian 15
- [ ] Seeder idempoten (deploy dua kali tidak menduplikasi)

## 17. Di Luar Scope (jangan dibangun)

Kategori/filter/search · diskon/kupon/poin · pembayaran production (hanya sandbox) · pembatalan pesanan manual (user/admin) · notifikasi email · integrasi ongkir eksternal (pakai flat) · multi-vendor · wishlist · ulasan produk · REST API · export laporan · dark mode · multi-bahasa · update stok real-time antar-browser.

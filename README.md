# KopiKasir

Aplikasi kasir dan manajemen stok sederhana untuk kedai kopi dan kantin, dibangun menggunakan Laravel, Blade, session authentication, role middleware, dan REST API Resource.

## Fitur Utama

- **Autentikasi & Hak Akses Berbasis Role (`admin` & `kasir`)**
  - **Admin:** Kelola kategori, kelola menu & stok, tambah stok, batalkan pesanan (status `diproses`), lihat riwayat stok, dan laporan penjualan per periode.
  - **Kasir:** Buat pesanan multi-item (POS), terima pembayaran (`tunai`, `qris`, `transfer`) dengan hitung kembalian otomatis di server, ubah status pesanan (`diproses` -> `siap` -> `selesai`), dan cetak struk.
- **Transaksi Atomik & Anti-Overstock**
  - Pembuatan pesanan menggunakan `DB::transaction()` dan `lockForUpdate()` terurut berdasarkan `menu.id` untuk mencegah stok minus saat transaksi bersamaan.
  - Stok langsung berkurang saat pesanan dibuat, tercatat di `stock_logs` (`keluar`), dan menu otomatis ditandai habis (`is_available = false`) jika stok mencapai 0.
  - Harga diambil sebagai snapshot (`price_at_transaction`) dan total dihitung di server.
- **Nilai Plus**
  - Dashboard ringkasan harian (omzet lunas hari ini, jumlah pesanan, menu terlaris, peringatan stok minimum).
  - Laporan penjualan per periode dengan rekap metode pembayaran.
  - Cetak struk thermal 80mm.
  - REST API Resource (`/api/v1/...`).

## Struktur Database (7 Tabel)

1. `users` — akun pengguna dengan kolom `role` (`admin` / `kasir`)
2. `categories` — kategori menu
3. `menus` — kode, nama, kategori, harga, `stock`, `min_stock`, `is_available`
4. `orders` — header pesanan (`order_code`, `user_id`, `customer_name`, `total_amount`, `status`, `payment_status`)
5. `order_items` — item pesanan dengan `price_at_transaction` dan `subtotal`
6. `payments` — data pembayaran (`method`, `amount`, `cash_received`, `change_amount`, `paid_at`)
7. `stock_logs` — riwayat mutasi stok (`keluar`, `batal_kembali`, `tambah_stok`)

## Instalasi & Menjalankan Aplikasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Buka browser ke `http://127.0.0.1:8000`.

## Akun Demo (Seeder)

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@kopikasir.test` | `password` |
| Kasir | `kasir@kopikasir.test` | `password` |

## Endpoint REST API (`/api/v1`)

Mendukung session cookie atau HTTP Basic Auth (`email` & `password`):

- `GET /api/v1/categories` — daftar kategori
- `GET /api/v1/menus` — daftar menu (opsional `?category_id=`, `?available_only=1`, `?low_stock=1`)
- `POST /api/v1/menus/{menu}/stock` — tambah stok menu *(Admin)*
- `GET /api/v1/orders` — daftar pesanan
- `POST /api/v1/orders` — buat pesanan multi-item
- `GET /api/v1/orders/{order}` — detail pesanan
- `POST /api/v1/orders/{order}/pay` — catat pembayaran
- `PATCH /api/v1/orders/{order}/status` — ubah status (`diproses` -> `siap` -> `selesai`)
- `POST /api/v1/orders/{order}/cancel` — batalkan pesanan & kembalikan stok *(Admin)*
- `GET /api/v1/stock-logs` — riwayat mutasi stok *(Admin)*

## Menjalankan Pengujian

```bash
php artisan test
```

# Panduan Demo 3 Menit — KopiKasir

## Persiapan Sebelum Demo

Jalankan reset database agar data demo segar dan konsisten:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

## Skenario Demo

1. **Login Kasir & Buat Pesanan Multi-Item**
   - Klik **Isi Akun Kasir** (`kasir@kopikasir.test` / `password`), lalu klik **Masuk**.
   - Buka menu **Buat Pesanan (POS)**.
   - Isi pemesan: `Meja 05 - Rina`.
   - Klik **Kopi Latte** sebanyak **2x** dan **Nasi Goreng** sebanyak **1x**.
   - Klik **Simpan Pesanan**. Total terhitung otomatis di server: `(2 x Rp 22.000) + Rp 28.000 = Rp 72.000`.

2. **Tunjukkan Stok Berkurang & Log Stok**
   - Pada halaman detail pesanan yang baru dibuat, gulir ke bagian **Riwayat Stok Terkait Pesanan Ini**.
   - Terlihat log `keluar` untuk **Kopi Latte** (`-2`, dari 20 menjadi 18) dan **Nasi Goreng** (`-1`, dari 15 menjadi 14).

3. **Uji Validasi Anti-Overstock (Pesan 50 Latte)**
   - Buka lagi **Buat Pesanan (POS)**.
   - Tambahkan **Kopi Latte**, ubah kolom jumlah (qty) menjadi `50`, isi nama pemesan `Uji Stok`, lalu klik **Simpan Pesanan**.
   - Sistem menolak transaksi dan menampilkan pesan error bahwa stok **Kopi Latte** tidak mencukupi (tersedia: 18, diminta: 50).

4. **Pembayaran Tunai & Kembalian**
   - Buka pesanan pertama (`Meja 05 - Rina`) melalui **Daftar Pesanan**.
   - Pada kartu **Pembayaran**, pilih metode **Tunai**, klik tombol **Rp 100.000**, lalu klik **Proses Pembayaran**.
   - Status bayar berubah menjadi **Lunas** dan kembalian tercatat otomatis **Rp 28.000**.
   - Opsional: klik **Cetak Struk** untuk menunjukkan tampilan struk siap cetak.

5. **Alur Status Pesanan**
   - Pada pesanan yang sama, klik **Ubah Status ke "Siap"**, lalu klik **Ubah Status ke "Selesai"**.

6. **Login Admin: Pembatalan, Tambah Stok, Dashboard & Laporan**
   - Klik **Keluar**, lalu masuk dengan akun **Admin** (`admin@kopikasir.test` / `password`).
   - Buka **Daftar Pesanan**, pilih pesanan berstatus `Diproses` (misal pesanan seed `Meja 03 - Sinta`), lalu pada kartu **Pembatalan Pesanan (Admin)** isi alasan dan klik **Batalkan Pesanan**. Stok `Americano` dan `Mie Goreng Spesial` otomatis kembali dan tercatat sebagai `batal_kembali` di **Riwayat Stok**.
   - Buka **Menu & Stok**, tambah stok untuk salah satu menu yang menipis (misal **Cappuccino** atau **Lychee Tea** yang stoknya 0) agar terlihat mutasi `tambah_stok` dan status kembali **Tersedia**.
   - Buka **Dashboard** (lihat omzet hari ini, jumlah pesanan, menu terlaris, peringatan stok minimum) dan **Laporan Penjualan** (lihat rekap periode dan metode pembayaran).

# Kedai Kopi Senja

## 1. Ringkasan Proyek

Kedai Kopi Senja adalah aplikasi pengelolaan kafe yang dibuat untuk memenuhi tugas UKK RPL 2026/2027 Varian C. Sistem ini dikembangkan menggunakan Laravel untuk membantu proses pengelolaan data bahan, menu, resep, stok, pesanan, dan pembayaran.

## 2. Teknologi yang Digunakan

- PHP 8.2
- Laravel
- MySQL
- HTML, CSS, dan JavaScript
- Git dan GitHub

## 3. Cara Menjalankan Proyek

1. Clone atau download repository.
2. Masuk ke folder proyek.
3. Pasang dependency PHP dan frontend:

```bash
composer install
npm install
```

4. Salin `.env.example` menjadi `.env`, lalu atur konfigurasi database.
5. Siapkan aplikasi dan database:

```bash
php artisan key:generate
php artisan migrate
```

6. Pastikan kategori master `DRINK / Minuman` dan `FOOD / Makanan` tersedia di tabel `kategori_menu` sesuai data pendukung `master_kategori_menu.csv`. Jika database baru, jalankan aplikasi untuk menambahkan keduanya melalui fitur manajemen kategori sebelum menjalankan import dari terminal.
7. Jalankan impor CSV dan seeder demo sesuai urutan pada bagian [Import CSV Resmi Varian C](#9-import-csv-resmi-varian-c).
8. Jalankan aplikasi:

```bash
php artisan serve
```

Untuk aset frontend selama pengembangan, jalankan `npm run dev` di terminal terpisah.

## 4. Struktur Database

Tabel yang telah disiapkan:

| No. | Tabel |
|---|---|
| 1 | users |
| 2 | cache |
| 3 | jobs |
| 4 | bahan |
| 5 | menu |
| 6 | resep |
| 7 | stok_masuk |
| 8 | pesanan |
| 9 | detail_pesanan |
| 10 | pembayaran |

## 5. Riwayat Progres Pengerjaan

### 15 November 2026 – Pembuatan Database

**Status:** Migration berhasil dijalankan.

Struktur database telah dibuat menggunakan Laravel Migration. Seluruh migration yang tercantum pada `php artisan migrate:status` berstatus `Ran`, sehingga tidak ada migration yang tertunda.

Perintah yang digunakan:

```bash
php artisan make:migration
php artisan migrate
php artisan migrate:status
```

## 6. Fitur yang Akan Dikembangkan

- Pengelolaan data bahan.
- Pengelolaan data menu.
- Pengelolaan resep.
- Pengelolaan stok masuk.
- Pengelolaan pesanan.
- Pengelolaan pembayaran.
- Laporan sesuai kebutuhan modul UKK.

## 7. Penggunaan AI

AI digunakan sebagai alat bantu referensi untuk memahami materi, mempelajari sintaks Laravel, dan membantu menganalisis kesalahan selama proses pengerjaan. Keputusan dan pemahaman implementasi tetap dipelajari dan diperiksa oleh pengembang.

## 8. Catatan

Dokumentasi ini akan diperbarui mengikuti perkembangan pengerjaan proyek Kedai Kopi Senja.

## 9. Import CSV Resmi Varian C

Setelah migration dan sebelum import, pastikan kategori `DRINK / Minuman` dan `FOOD / Makanan` sudah tersedia di tabel `kategori_menu`; bila belum, tambahkan melalui fitur manajemen kategori. `master_kategori_menu.csv` berada di folder `Data_Seeder_CSV` dan berfungsi sebagai data pendukung/acuan pemetaan kategori menu; file tersebut bukan salah satu dari tiga CSV yang diimpor oleh command.

Import dijalankan secara manual melalui terminal:

```bash
php artisan ukk:import-csv
```

Command tersebut membaca tiga file di `Data_Awal`: `bahan.csv`, `menu.csv`, dan `resep.csv`. Data bahan, menu, dan resep ditulis dalam satu transaksi; kegagalan database membatalkan seluruh perubahan. Import tidak meminta email Manajer dan tidak membuat catatan pergerakan stok.

Import mempertahankan record yang sudah ada dan tidak mengganti nilai atau menghapus data. Identitas dicocokkan berdasarkan kode dan nama yang dinormalisasi; nama yang sama dengan kode berbeda dapat dipetakan ke record lama, sedangkan konflik kode/nama atau kategori membatalkan import sebelum penulisan. Perbedaan pada data nonidentitas seperti stok, harga, status, dan takaran resep dipertahankan dan dilaporkan. Komposisi resep yang sudah ada dilewati.

Satuan bahan dan takaran resep dinormalisasi sebagai berikut:

- `kg` menjadi `g`, dan nilai stok/takaran dikalikan 1.000.
- `liter` menjadi `ml`, dan nilai stok/takaran dikalikan 1.000.
- `g`, `ml`, dan `pcs` tetap memakai satuan asal; `pcs` tidak dikonversi.
- Harga per satuan dari bahan bersatuan `kg` atau `liter` dibagi 1.000. Harga untuk `g`, `ml`, dan `pcs` tetap.

Pencocokan nama bahan resep mengabaikan kapitalisasi dan merapatkan spasi. Alias typo `Biji kopi arabica` dipetakan ke bahan master `Biji kopi arabika`. Jika bahan resep tidak ditemukan di master bahan, baris resep dilewati dan dilaporkan; bahan baru tidak dibuat otomatis. CSV resmi memuat contoh bahan tak dikenal `Susu oat` dan `Sirup vanila`.

Setelah import berhasil, seeder demo dapat dijalankan secara terpisah untuk menetapkan stok `Susu UHT` (`BHN-003`) menjadi **300 ml**:

```bash
php artisan db:seed --class="Database\Seeders\SetDemoSusuUhtStockSeeder"
```

Seeder ini menetapkan saldo stok, bukan membuat transaksi stok masuk. Import maupun seeder tidak dijalankan otomatis saat aplikasi dibuka; jalankan setiap perintah secara eksplisit bila diperlukan.

## 10. Automated Test

Jalankan automated test dengan:

```bash
php artisan test
```

Konfigurasi PHPUnit memakai SQLite in-memory (`:memory:`). Test import dan transaksi memeriksa koneksi efektif sebelum menyiapkan tabel, sehingga test berhenti bila koneksi bukan SQLite in-memory.
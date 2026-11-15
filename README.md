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
3. Jalankan perintah:

```bash
composer install
```

4. Salin file `.env.example` menjadi `.env`.
5. Atur konfigurasi database pada file `.env`.
6. Jalankan:

```bash
php artisan key:generate
php artisan migrate
php artisan serve
```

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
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

## 9. Import CSV Resmi Varian C

Impor CSV dijalankan melalui terminal, bukan melalui panel aplikasi:

```bash
php artisan ukk:import-csv email-manajer@example.com
```

Gunakan email akun Manajer yang akan dicatat pada pergerakan stok demo. Sistem hanya membaca lima berkas resmi di `database/data/UKK_RPL_2026-2027_CSV_Siswa/Varian_C_Kafe/` dan memeriksa keberadaan, header, jumlah kolom, nilai numerik, satuan, serta referensi kategori/menu sebelum menulis data. Seluruh penulisan kategori, bahan, menu, resep, dan stok berada dalam satu transaksi; kegagalan database membatalkan seluruh perubahan.

Impor mempertahankan record yang sudah ada dan tidak mengganti nilai atau menghapus data. Identitas data dicocokkan berdasarkan kode resmi, dengan pencocokan nama yang tidak peka huruf besar-kecil dan merapatkan spasi sebagai pencegah duplikasi untuk data lama tanpa kode resmi. Komposisi resep yang sudah ada juga dilewati. Jika nama menu sudah ada dengan kode berbeda, resep CSV untuk menu tersebut dilewati agar komposisi lama tidak tercampur dengan resep resmi.

Nilai `kg` dikonversi ke `g` dan `liter` ke `ml`; jumlah stok dan takaran dikalikan 1.000. Harga per satuan hanya dibagi 1.000 untuk bahan yang sumbernya memakai `kg` atau `liter`; harga untuk `g`, `ml`, dan `pcs` dipertahankan. Satuan `pcs` tetap `pcs`. Bahan baru mendapat `stok_minimum` 0. Nama bahan resep dicocokkan setelah normalisasi huruf/spasi; alias resmi `Biji kopi arabica` dipetakan ke `Biji kopi arabika`. Bahan resep yang tidak ada pada master, termasuk `Susu oat` dan `Sirup vanila`, dilewati dan dilaporkan.

CSV stok demo tidak menyediakan tanggal atau pengguna. Catatan stok impor menggunakan tanggal saat impor, Manajer yang sedang login, dan penanda sumber `CSV resmi: seed_stok_demo.csv`; penanda ini dipakai untuk mencegah pergerakan stok yang sama ditambahkan ulang. Hasil impor menampilkan jumlah data berhasil, dilewati, dan gagal per jenis data serta totalnya.
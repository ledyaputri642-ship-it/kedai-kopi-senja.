# Kedai Kopi Senja

Aplikasi Sistem Informasi Manajemen Kafe untuk memenuhi Uji Kompetensi Keahlian (UKK) Rekayasa Perangkat Lunak Tahun Ajaran 2026/2027, Soal 3 Varian C – Kafe.

## 1. Ringkasan Proyek

Kedai Kopi Senja merupakan aplikasi berbasis web untuk membantu pengelolaan operasional kafe, mulai dari pengelolaan bahan, menu, resep, persediaan, pesanan, pembayaran, hingga laporan.

Aplikasi dikembangkan menggunakan Laravel dan MySQL dengan menerapkan aturan bisnis sesuai kebutuhan pada Modul UKK Varian C.

## 2. Teknologi yang Digunakan

- PHP 8.2
- Laravel 12
- MySQL
- HTML, CSS, dan JavaScript
- Node.js dan npm
- Git dan GitHub

## 3. Fitur Aplikasi

### A. Autentikasi dan Hak Akses
- Login dan logout.
- Registrasi pelanggan.
- Reset password pelanggan.
- Pembagian akses berdasarkan peran pengguna.

### B. Pengelolaan Data oleh Manajer
- Dashboard Manajer.
- Pengelolaan data bahan.
- Pengelolaan kategori menu.
- Pengelolaan data menu.
- Pengelolaan resep dan komposisi bahan.
- Pengelolaan stok masuk.
- Pemantauan stok bahan.
- Laporan bahan menipis.
- Laporan penjualan.
- Laporan margin.

### C. Transaksi oleh Kasir
- Melihat daftar menu.
- Membuat pesanan.
- Melihat daftar dan detail pesanan.
- Memproses dan menyelesaikan pesanan.
- Membatalkan pesanan sesuai aturan status.
- Melihat rincian pembayaran.
- Mencetak struk pesanan.

### D. Fitur Pelanggan
- Melihat menu.
- Membuat pesanan mandiri melalui aplikasi web.
- Melihat riwayat dan status pesanan.

### E. Integrasi API
- Supplier API untuk memperoleh informasi harga bahan.
- Customer API sebagai backend pendukung aplikasi pelanggan Android yang direncanakan.

### F. Import Data
- Import bahan, menu, dan resep menggunakan CSV resmi Varian C.
- Normalisasi satuan dan nama bahan.
- Penanganan bahan yang tidak ditemukan pada master data.

## 4. Struktur Database

Tabel utama yang digunakan dalam aplikasi:

| No. | Nama Tabel | Keterangan |
|---|---|---|
| 1 | users | Data pengguna |
| 2 | kategori_menu | Kategori menu |
| 3 | bahan | Data bahan |
| 4 | menu | Data menu |
| 5 | resep | Komposisi bahan menu |
| 6 | stok_masuk | Riwayat penambahan stok |
| 7 | pesanan | Data transaksi pesanan |
| 8 | detail_pesanan | Rincian menu dalam pesanan |
| 9 | pembayaran | Data pembayaran |
| 10 | penggunaan_bahan_pesanan | Catatan penggunaan bahan pada pesanan |

Laravel juga menggunakan tabel pendukung seperti `cache`, `jobs`, dan `migrations`.

## 5. Aturan Bisnis Utama

1. Menu hanya dapat dipesan jika memiliki resep aktif.
2. Sistem memvalidasi ketersediaan bahan sebelum menerima pesanan.
3. Stok bahan dikurangi berdasarkan komposisi resep dan jumlah pesanan.
4. Pesanan ditolak apabila stok bahan tidak mencukupi.
5. Menu dapat ditandai habis apabila bahan tidak mencukupi untuk satu porsi.
6. Status pesanan mengikuti urutan Baru, Diproses, dan Selesai.
7. Pembatalan pesanan hanya dapat dilakukan oleh Kasir ketika status masih Baru.
8. Stok bahan dikembalikan ketika pesanan berhasil dibatalkan.
9. Service charge sebesar 5% dari subtotal.
10. Pajak sebesar 10% dari subtotal ditambah service charge.
11. Perhitungan transaksi menggunakan nilai harga yang tersimpan pada pesanan.

## 6. Cara Menjalankan Proyek

### Persiapan

Pastikan PHP, Composer, Node.js, npm, dan MySQL sudah terpasang.

Clone repository:

```bash
git clone URL_REPOSITORY
```

Masuk ke folder proyek:

```bash
cd kedai-kopi-senja
```

Pasang dependency:

```bash
composer install
npm install
```

Salin file konfigurasi:

```bash
cp .env.example .env
```

Sesuaikan konfigurasi database pada file `.env`, kemudian jalankan:

```bash
php artisan key:generate
php artisan migrate
```

### Menyiapkan Data Master dan CSV

Sebelum import CSV, pastikan kategori `DRINK / Minuman` dan `FOOD / Makanan` tersedia pada tabel `kategori_menu`.

File `master_kategori_menu.csv` berada di folder `Data_Seeder_CSV` dan digunakan sebagai acuan data kategori.

Jalankan import data resmi:

```bash
php artisan ukk:import-csv
```

Command membaca tiga file pada folder `Data_Awal`:

- `bahan.csv`
- `menu.csv`
- `resep.csv`

Setelah import, seeder stok demo dapat dijalankan secara terpisah jika diperlukan:

```bash
php artisan db:seed --class="Database\Seeders\SetDemoSusuUhtStockSeeder"
```

Seeder tersebut menetapkan stok Susu UHT (`BHN-003`) menjadi 300 ml, bukan membuat transaksi stok masuk.

### Menjalankan Aplikasi

Jalankan server Laravel:

```bash
php artisan serve
```

Untuk pengembangan frontend, jalankan pada terminal terpisah:

```bash
npm run dev
```

Untuk membangun aset frontend:

```bash
npm run build
```

## 7. Import CSV Resmi Varian C

Import CSV dilakukan secara manual melalui terminal menggunakan:

```bash
php artisan ukk:import-csv
```

Import bahan, menu, dan resep diproses dalam satu transaksi database. Apabila terjadi kegagalan database, perubahan dalam transaksi dibatalkan.

Ketentuan import:

- Data yang sudah ada tidak otomatis dihapus.
- Nilai data yang sudah ada tidak otomatis ditimpa.
- Pencocokan identitas menggunakan kode dan nama yang dinormalisasi.
- Konflik kode, nama, atau kategori dapat membatalkan import.
- Perbedaan data nonidentitas seperti stok, harga, status, dan takaran resep dipertahankan dan dilaporkan.
- Komposisi resep yang sudah tersedia akan dilewati.
- Bahan yang tidak ditemukan pada master bahan tidak dibuat otomatis.

### Normalisasi Satuan

| Satuan Asal | Satuan Hasil | Konversi |
|---|---|---|
| kg | g | Dikalikan 1.000 |
| liter | ml | Dikalikan 1.000 |
| g | g | Tetap |
| ml | ml | Tetap |
| pcs | pcs | Tetap |

Harga per satuan untuk bahan dengan satuan kg atau liter dibagi 1.000 agar sesuai dengan satuan dasar.

Pencocokan nama bahan mengabaikan kapitalisasi dan merapatkan spasi. Alias typo `Biji kopi arabica` dipetakan ke `Biji kopi arabika`.

Baris resep dengan bahan yang tidak ditemukan akan dilewati dan dilaporkan. CSV resmi memiliki contoh bahan yang tidak tersedia pada master bahan, yaitu `Susu oat` dan `Sirup vanila`.

## 8. Integrasi API

### Supplier API

Supplier API digunakan untuk mengambil informasi harga bahan dari layanan pemasok.

Informasi yang disediakan meliputi:

- Kode dan nama bahan.
- Harga berdasarkan satuan dasar.
- Tanggal pembaruan harga.

Endpoint:

```http
GET /harga-bahan
```

Autentikasi menggunakan header:

```http
X-API-Key: API_KEY
```

API key disimpan pada konfigurasi lingkungan `.env` dan tidak boleh ditulis langsung di dalam kode atau dibagikan ke publik.

Jika layanan pemasok tidak tersedia, sistem menggunakan harga terakhir yang tersimpan beserta tanggal pembaruannya.

### Customer API

Customer API disiapkan sebagai backend untuk mendukung pengembangan aplikasi pelanggan Android, termasuk kebutuhan registrasi, login, pemesanan, dan informasi status pesanan.

Pengembangan aplikasi Android (APK) merupakan pekerjaan lanjutan yang belum menjadi fokus pengerjaan aplikasi web ini.


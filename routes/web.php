<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\DashboardManajerController;
use App\Http\Controllers\KasirBuatPesananController;
use App\Http\Controllers\KategoriMenuController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ImportCsvController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuManajemenController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PasswordManajerController;
use App\Http\Controllers\PasswordAkunController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PesananKasirController;
use App\Http\Controllers\RiwayatPesananController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ResepController;
use App\Http\Controllers\StokBahanController;
use App\Http\Controllers\StokMasukController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('login-pelanggan');
});

Route::get('/login', function () {
    return view('login-pelanggan');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.store');

Route::get('/forgot-password', [PasswordResetController::class, 'create'])
    ->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'storeLink'])
    ->middleware('throttle:6,1')
    ->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])
    ->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'update'])
    ->middleware('throttle:6,1')
    ->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/register', function () {
    return view('register-pelanggan');
})->name('register');

Route::post('/register', [RegisterController::class, 'register'])
    ->name('register.store');

// KHUSUS KASIR
Route::middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/kasir/menu', [MenuController::class, 'kasir'])->name('kasir.menu.index');
    Route::get('/kasir/password', [PasswordAkunController::class, 'edit'])->name('kasir.password.edit');
    Route::put('/kasir/password', [PasswordAkunController::class, 'update'])->name('kasir.password.update');
    Route::get('/kasir/pesanan/buat', [KasirBuatPesananController::class, 'create'])->name('kasir.pesanan.create');
    Route::post('/kasir/pesanan/buat', [KasirBuatPesananController::class, 'store'])->name('kasir.pesanan.store');
    Route::get('/kasir/pesanan', [PesananKasirController::class, 'index'])->name('kasir.pesanan.index');
    Route::get('/kasir/pesanan/{id}', [PesananKasirController::class, 'show'])->name('kasir.pesanan.show');
    Route::patch('/kasir/pesanan/{id}/status', [PesananKasirController::class, 'updateStatus'])->name('kasir.pesanan.status');
    Route::patch('/kasir/pesanan/{id}/batal', [PesananKasirController::class, 'cancel'])->name('kasir.pesanan.cancel');

    Route::get('/dashboard-kasir', function () {
        return view('dashboard-kasir');
    })->name('dashboard.kasir');
});

// KHUSUS PELANGGAN
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/pelanggan/password', [PasswordAkunController::class, 'edit'])->name('pelanggan.password.edit');
    Route::put('/pelanggan/password', [PasswordAkunController::class, 'update'])->name('pelanggan.password.update');
    Route::get('/dashboard-pelanggan', function () {
        return view('dashboard-pelanggan');
    })->name('dashboard.pelanggan');

    Route::get('/menu', [MenuController::class, 'index'])
        ->name('menu.pelanggan');

    Route::get('/pesanan/buat', [PesananController::class, 'create'])
        ->name('pesanan.create');

    Route::post('/pesanan', [PesananController::class, 'store'])
        ->name('pesanan.store');

    Route::get('/riwayat-pesanan', [RiwayatPesananController::class, 'index'])->name('pesanan.riwayat');
    Route::get('/riwayat-pesanan/{id}', [RiwayatPesananController::class, 'show'])->name('pesanan.riwayat.show');
});

// KHUSUS MANAJER
Route::middleware(['auth', 'role:manajer'])->group(function () {
    Route::get('/manajer/password', [PasswordManajerController::class, 'edit'])->name('manajer.password.edit');
    Route::put('/manajer/password', [PasswordManajerController::class, 'update'])->name('manajer.password.update');
    Route::post('/laporan/sinkronkan-harga-supplier', [LaporanController::class, 'sinkronkanHargaSupplier'])->name('laporan.supplier.sync');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');

    Route::get('/dashboard-manajer', [DashboardManajerController::class, 'index'])
        ->name('dashboard.manajer');
    Route::get('/import-csv', [ImportCsvController::class, 'index'])
        ->name('import-csv.index');
    Route::post('/import-csv', [ImportCsvController::class, 'store'])
        ->name('import-csv.store');

    Route::resource('data-menu', MenuManajemenController::class)
        ->parameters(['data-menu' => 'menu'])
        ->except(['show', 'destroy']);

    Route::patch('/kategori-menu/{kategoriMenu}/status', [KategoriMenuController::class, 'toggleStatus'])
        ->name('kategori-menu.toggle-status');
    Route::resource('kategori-menu', KategoriMenuController::class)
        ->parameters(['kategori-menu' => 'kategoriMenu'])
        ->except(['show', 'destroy']);

    Route::resource('bahan', BahanController::class)->except(['show']);

    Route::patch('/resep/{resep}/status', [ResepController::class, 'toggleStatus'])
        ->name('resep.toggle-status');
    Route::resource('resep', ResepController::class)
        ->except(['show', 'destroy']);

    Route::get('/stok-bahan', [StokBahanController::class, 'index'])->name('stok-bahan.index');

    Route::get('/stok', [StokMasukController::class, 'index'])
        ->name('stok.index');

    Route::get('/stok/create', [StokMasukController::class, 'create'])
        ->name('stok.create');

    Route::post('/stok', [StokMasukController::class, 'store'])
        ->name('stok.store');
});

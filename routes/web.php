<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\KasirBuatPesananController;
use App\Http\Controllers\KategoriMenuController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuManajemenController;
use App\Http\Controllers\OfficialCsvImportController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PesananKasirController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ResepController;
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
    Route::get('/dashboard-pelanggan', function () {
        return view('dashboard-pelanggan');
    })->name('dashboard.pelanggan');

    Route::get('/menu', [MenuController::class, 'index'])
        ->name('menu.pelanggan');

    Route::get('/pesanan/buat', [PesananController::class, 'create'])
        ->name('pesanan.create');

    Route::post('/pesanan', [PesananController::class, 'store'])
        ->name('pesanan.store');
});

// KHUSUS MANAJER
Route::middleware(['auth', 'role:manajer'])->group(function () {
    Route::get('/dashboard-manajer', function () {
        return view('dashboard-manajer');
    })->name('dashboard.manajer');

    Route::get('/import-csv', [OfficialCsvImportController::class, 'index'])
        ->name('import-csv.index');

    Route::post('/import-csv', [OfficialCsvImportController::class, 'store'])
        ->name('import-csv.store');

    Route::resource('data-menu', MenuManajemenController::class)
        ->parameters(['data-menu' => 'menu'])
        ->except(['show', 'destroy']);

    Route::resource('kategori-menu', KategoriMenuController::class)
        ->parameters(['kategori-menu' => 'kategoriMenu'])
        ->except(['show']);

    Route::resource('bahan', BahanController::class)
        ->except(['show', 'destroy']);

    Route::resource('resep', ResepController::class)
        ->except(['show']);

    Route::get('/stok', [StokMasukController::class, 'index'])
        ->name('stok.index');

    Route::get('/stok/create', [StokMasukController::class, 'create'])
        ->name('stok.create');

    Route::post('/stok', [StokMasukController::class, 'store'])
        ->name('stok.store');
});

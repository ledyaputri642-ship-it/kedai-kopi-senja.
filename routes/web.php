<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    return view('login-pelanggan');
});

Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::get('/dashboard-pelanggan', function () {
    return view('dashboard-pelanggan');
})->middleware('auth')->name('dashboard.pelanggan');
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegisterController;

Route::get('/', function () {
    return view('login-pelanggan');
});

Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::get('/dashboard-pelanggan', function () {
    return view('dashboard-pelanggan');
})->middleware('auth')->name('dashboard.pelanggan');
Route::get('/register', function () {
    return view('register-pelanggan');
})->name('register');

Route::post('/register', [RegisterController::class, 'register'])->name('register.store');
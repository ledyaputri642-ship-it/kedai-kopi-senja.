<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\MenuController;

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

Route::get('/menu', [MenuController::class, 'index'])
    ->middleware('auth')
    ->name('menu.pelanggan');

<?php

use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\CustomerRegistrationController;
use Illuminate\Support\Facades\Route;

Route::post('/pelanggan/registrasi', [CustomerRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('pelanggan.registrasi');

Route::post('/pelanggan/login', [CustomerAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('pelanggan.login');

Route::post('/pelanggan/logout', [CustomerAuthController::class, 'logout'])
    ->middleware(['auth:sanctum', 'role:pelanggan'])
    ->name('pelanggan.logout');

<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    // Register
    Route::get('/daftar', [RegisterController::class, 'show'])
        ->name('register');

    Route::post('/daftar', [RegisterController::class, 'store']);

    // Login
    Route::get('/masuk', [LoginController::class, 'show'])
        ->name('login');

    Route::post('/masuk', [LoginController::class, 'store']);

    // Lupa Password
    Route::get('/lupa-sandi', [ForgotPasswordController::class, 'show'])
        ->name('password.request');

    Route::post('/lupa-sandi', [ForgotPasswordController::class, 'sendResetLink'])
        ->name('password.email');

    // Reset Password
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])
        ->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
        ->name('password.update');
});

// Logout
Route::post('/keluar', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
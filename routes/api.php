<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Buyer\PembayaranController;

// Webhook pembayaran Midtrans.
// Tidak membutuhkan login pembeli.
Route::post('/midtrans/notification', [
    PembayaranController::class,
    'webhook',
])->name('midtrans.notification');
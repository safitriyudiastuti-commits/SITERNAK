<?php

use App\Http\Controllers\Seller\ChatController;
use App\Http\Controllers\Seller\BalanceController;
use App\Http\Controllers\Seller\ContestHistoryController;
use App\Http\Controllers\Seller\DashboardController;
use App\Http\Controllers\Seller\EarningController;
use App\Http\Controllers\Seller\FeedbackController;
use App\Http\Controllers\Seller\FinancialReportController;
use App\Http\Controllers\Seller\LivestockController;
use App\Http\Controllers\Seller\LivestockProductController;
use App\Http\Controllers\Seller\OrderController;
use App\Http\Controllers\Seller\PerformanceController;
use App\Http\Controllers\Seller\ReviewController;
use App\Http\Controllers\Seller\StoreApplicationController;
use App\Http\Controllers\Seller\StoreProfileController;
use App\Http\Controllers\Seller\StoreVerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('seller')->name('seller.')->group(function () {

    // Fitur #22: Ajukan buka toko (pembeli biasa boleh mengakses)
    Route::get('toko/pengajuan', [StoreApplicationController::class, 'create'])->name('toko.pengajuan');
    Route::post('toko/pengajuan', [StoreApplicationController::class, 'store'])->name('toko.pengajuan.store');

    // Hanya untuk peternak yang sudah disetujui
    Route::middleware('seller.active')->group(function () {
        Route::get('saldo', [BalanceController::class, 'index'])->name('saldo.index');
        Route::post('saldo/tarik', [BalanceController::class, 'withdraw'])->name('saldo.tarik');
        Route::get('laporan', [FinancialReportController::class, 'index'])->name('laporan.index');
        Route::get('laporan/excel', [FinancialReportController::class, 'excel'])->name('laporan.excel');
        Route::get('laporan/pdf', [FinancialReportController::class, 'pdf'])->name('laporan.pdf');
        Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('performa', [PerformanceController::class, 'index'])->name('performa.index');
        Route::get('penghasilan', [EarningController::class, 'index'])->name('penghasilan.index');
        Route::get('penghasilan/ekspor', [EarningController::class, 'export'])->name('penghasilan.export');
        Route::get('penilaian', [ReviewController::class, 'index'])->name('penilaian.index');
        Route::post('penilaian/{review}/balas', [ReviewController::class, 'reply'])
            ->whereNumber('review')
            ->name('penilaian.reply');

        // Pesanan peternak
        Route::get('pesanan', [OrderController::class, 'index'])->name('pesanan.index');
        Route::get('pesanan/{order}', [OrderController::class, 'show'])
            ->whereNumber('order')
            ->name('pesanan.show');

        Route::post('pesanan/{order}/confirm', [OrderController::class, 'confirm'])
            ->whereNumber('order')
            ->name('pesanan.confirm');

        Route::post('pesanan/{order}/reject', [OrderController::class, 'reject'])
            ->whereNumber('order')
            ->name('pesanan.reject');

        Route::post('pesanan/{order}/konfirmasi-cod', [OrderController::class, 'confirmCod'])
            ->whereNumber('order')
            ->name('pesanan.konfirmasi-cod');

        Route::post('pesanan/{order}/siapkan-pengiriman', [OrderController::class, 'prepareShipment'])
            ->whereNumber('order')
            ->name('pesanan.siapkan-pengiriman');

        // Peternak menandai pesanan yang sudah dikirim kepada pembeli
        Route::post('pesanan/{order}/tandai-dikirim', [OrderController::class, 'markShipped'])
            ->whereNumber('order')
            ->name('pesanan.tandai-dikirim');

        Route::post('pesanan/{order}/cancel', [OrderController::class, 'cancel'])
            ->whereNumber('order')
            ->name('pesanan.cancel');

        Route::get('hasil-ternak', [LivestockProductController::class, 'index'])->name('hasil-ternak.index');
        Route::get('hasil-ternak/create', [LivestockProductController::class, 'create'])->name('hasil-ternak.create');
        Route::post('hasil-ternak', [LivestockProductController::class, 'store'])->name('hasil-ternak.store');
        Route::get('hasil-ternak/{product}/edit', [LivestockProductController::class, 'edit'])->name('hasil-ternak.edit');
        Route::put('hasil-ternak/{product}', [LivestockProductController::class, 'update'])->name('hasil-ternak.update');
        Route::delete('hasil-ternak/{product}', [LivestockProductController::class, 'destroy'])->name('hasil-ternak.destroy');
        Route::get('hasil-ternak/{product}/restock', [LivestockProductController::class, 'restockForm'])->name('hasil-ternak.restock.form');
        Route::post('hasil-ternak/{product}/restock', [LivestockProductController::class, 'restock'])->name('hasil-ternak.restock');

        Route::get('ternak', [LivestockController::class, 'index'])->name('ternak.index');
        Route::get('ternak/create', [LivestockController::class, 'create'])->name('ternak.create');
        Route::post('ternak', [LivestockController::class, 'store'])->name('ternak.store');
        Route::get('ternak/{livestock}', [LivestockController::class, 'show'])->name('ternak.show');
        Route::get('ternak/{livestock}/edit', [LivestockController::class, 'edit'])->name('ternak.edit');
        Route::put('ternak/{livestock}', [LivestockController::class, 'update'])->name('ternak.update');
        Route::delete('ternak/{livestock}', [LivestockController::class, 'destroy'])->name('ternak.destroy');
        Route::post('ternak/{livestock}/kontes', [ContestHistoryController::class, 'store'])->name('ternak.kontes.store');
        Route::delete('ternak/{livestock}/kontes/{history}', [ContestHistoryController::class, 'destroy'])->name('ternak.kontes.destroy');
        Route::get('ternak/{livestock}/kontes/{history}/sertifikat', [ContestHistoryController::class, 'certificate'])->name('ternak.kontes.sertifikat');

        Route::get('dasbor', [DashboardController::class, 'index'])->name('dasbor');
        Route::get('toko/profil', [StoreProfileController::class, 'edit'])->name('toko.profil');
        Route::put('toko/profil', [StoreProfileController::class, 'update'])->name('toko.profil.update');
        Route::get('toko/libur', [StoreProfileController::class, 'libur'])->name('toko.libur');
        Route::put('toko/libur', [StoreProfileController::class, 'updateLibur'])->name('toko.libur.update');
        Route::get('toko/verifikasi', [StoreVerificationController::class, 'show'])->name('toko.verifikasi');
        Route::get('toko/verifikasi/dokumen/{document}', [StoreVerificationController::class, 'document'])
            ->name('toko.verifikasi.dokumen');

        // Fitur chat dengan pembeli.
        Route::get('chat', [ChatController::class, 'index'])
            ->name('chat.index');

        // Memperbarui daftar percakapan secara otomatis.
        Route::get('chat/updates', [ChatController::class, 'updates'])
            ->name('chat.updates');

        // Mengambil pesan terbaru secara otomatis.
        Route::get('chat/{conversation}/messages', [ChatController::class, 'messages'])
            ->whereNumber('conversation')
            ->name('chat.messages');

        Route::get('chat/{conversation}', [ChatController::class, 'show'])
            ->whereNumber('conversation')
            ->name('chat.show');

        Route::post('chat/{conversation}', [ChatController::class, 'send'])
            ->whereNumber('conversation')
            ->name('chat.send');
    });
});
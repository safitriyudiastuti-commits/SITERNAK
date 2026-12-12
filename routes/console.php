<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\OrderAutomationService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('siternak:batalkan-pesanan-tidak-direspons', function (OrderAutomationService $orders): void {
    $processed = $orders->cancelUnresponsivePendingOrders();
    $this->info("{$processed} pesanan dibatalkan karena tidak direspons.");
})->purpose('Batalkan pesanan yang tidak direspons peternak sesuai batas waktu.');

Artisan::command('siternak:batalkan-pesanan-belum-dibayar', function (OrderAutomationService $orders): void {
    $processed = $orders->cancelUnpaidConfirmedOrders();
    $this->info("{$processed} pesanan dibatalkan karena belum dibayar.");
})->purpose('Batalkan pesanan terkonfirmasi yang belum dibayar sesuai batas waktu.');

Artisan::command('siternak:selesaikan-pesanan-otomatis', function (OrderAutomationService $orders): void {
    $processed = $orders->completeShippedOrders();
    $this->info("{$processed} pesanan ditandai selesai otomatis.");
})->purpose('Selesaikan pesanan terkirim yang belum dikonfirmasi pembeli.');

Schedule::command('siternak:batalkan-pesanan-tidak-direspons')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('siternak:batalkan-pesanan-belum-dibayar')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('siternak:selesaikan-pesanan-otomatis')->everyFifteenMinutes()->withoutOverlapping();

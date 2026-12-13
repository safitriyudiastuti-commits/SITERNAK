<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;

class PlatformFinanceController extends Controller
{
    public function index()
    {
        $orders = Order::with(['store.owner'])
            ->where('status', 'selesai')
            ->latest('updated_at')
            ->paginate(10);

        $completedOrders = Order::where('status', 'selesai')
            ->get(['id', 'total_harga', 'service_fee']);

        $totalOrders = $completedOrders->count();

        $totalGross = $completedOrders->sum(
            fn ($order) => (float) $order->total_harga
        );

        /*
        |--------------------------------------------------------------------------
        | Perhitungan Komisi Platform 3% (Kode Sebelumnya)
        |--------------------------------------------------------------------------
        | Dipertahankan sebagai referensi, tetapi tidak digunakan.
        */

        /*
        $feePercent = (float) config('siternak.platform_fee_percent', 3);

        $totalPlatformFee = $completedOrders->sum(
            fn ($order) => round(
                (float) $order->total_harga * $feePercent / 100
            )
        );
        */

        // Pendapatan platform berasal dari biaya layanan pembeli.
        $totalPlatformFee = $completedOrders->sum(
            fn ($order) => (float) $order->service_fee
        );

        return view('admin.keuangan-platform.index', compact(
            'orders',
            'totalOrders',
            'totalGross',
            'totalPlatformFee'
        ));
    }
}
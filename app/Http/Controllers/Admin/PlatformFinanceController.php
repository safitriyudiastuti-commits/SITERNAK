<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class PlatformFinanceController extends Controller
{
    public function index()
    {
        $feePercent = (float) config('siternak.platform_fee_percent', 3);

        $orders = Order::with(['store.owner'])
            ->where('status', 'selesai')
            ->latest('updated_at')
            ->paginate(10);

        $completedOrders = Order::where('status', 'selesai')
            ->get(['id', 'total_harga']);

        $totalOrders = $completedOrders->count();

        $totalGross = $completedOrders->sum(
            fn ($order) => (float) $order->total_harga
        );

        // Mengikuti pembulatan biaya platform pada penghasilan penjual.
        $totalPlatformFee = $completedOrders->sum(
            fn ($order) => round(
                (float) $order->total_harga * $feePercent / 100
            )
        );

        return view('admin.keuangan-platform.index', compact(
            'orders',
            'feePercent',
            'totalOrders',
            'totalGross',
            'totalPlatformFee'
        ));
    }
}

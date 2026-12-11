<?php

namespace App\Http\Controllers\Seller;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $store = $this->activeStore($request);
        $filters = $request->validate([
            'periode' => ['sometimes', 'in:30,90,semua'],
        ]);
        $period = $filters['periode'] ?? '30';
        $startDate = $period === 'semua' ? null : now()->subDays((int) $period - 1)->startOfDay();

        $orders = DB::table('orders')->where('store_id', $store->id);
        if ($startDate !== null) {
            $orders->where('created_at', '>=', $startDate);
        }
        $totalOrders = (clone $orders)->count();
        $statusCounts = (clone $orders)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $completedOrders = (int) ($statusCounts['selesai'] ?? 0);
        $rejectedOrders = (int) ($statusCounts['ditolak'] ?? 0);
        $cancelledOrders = (int) ($statusCounts['dibatalkan'] ?? 0);

        $reviews = Review::query()->where('store_id', $store->id);
        if ($startDate !== null) {
            $reviews->where('created_at', '>=', $startDate);
        }
        $reviewCount = (clone $reviews)->count();
        $averageRating = (float) ((clone $reviews)->avg('rating') ?? 0);

        $bestSellingProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)
            ->where('orders.status', 'selesai')
            ->when($startDate !== null, fn ($query) => $query->where('orders.created_at', '>=', $startDate))
            ->select('order_items.nama_item')
            ->selectRaw('SUM(order_items.jumlah) as total_terjual, SUM(order_items.subtotal) as omzet')
            ->groupBy('order_items.nama_item')
            ->orderByDesc('omzet')
            ->limit(5)
            ->get();

        return view('seller.performa.index', [
            'store' => $store,
            'period' => $period,
            'totalOrders' => $totalOrders,
            'completedOrders' => $completedOrders,
            'rejectedOrders' => $rejectedOrders,
            'cancelledOrders' => $cancelledOrders,
            'completedPercent' => $totalOrders > 0 ? round($completedOrders / $totalOrders * 100, 1) : 0,
            'rejectedPercent' => $totalOrders > 0 ? round($rejectedOrders / $totalOrders * 100, 1) : 0,
            'cancelledPercent' => $totalOrders > 0 ? round($cancelledOrders / $totalOrders * 100, 1) : 0,
            'averageRating' => $averageRating,
            'reviewCount' => $reviewCount,
            'bestSellingProducts' => $bestSellingProducts,
        ]);
    }

    private function activeStore(Request $request): Store
    {
        return Store::query()
            ->where('user_id', $request->user()->id)
            ->where('status', StoreStatus::Active->value)
            ->latest('id')
            ->firstOrFail();
    }
}

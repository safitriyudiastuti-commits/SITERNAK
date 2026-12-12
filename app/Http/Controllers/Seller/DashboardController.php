<?php

namespace App\Http\Controllers\Seller;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Livestock;
use App\Models\LivestockContestHistory;
use App\Models\LivestockProduct;
use App\Models\Order;
use App\Models\Store;
use App\Services\SellerBalanceService;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, SellerBalanceService $balances): View
    {
        $store = Store::with('owner')
            ->where('user_id', $request->user()->id)
            ->where('status', StoreStatus::Active->value)
            ->latest('id')
            ->firstOrFail();

        $availableLivestock = Livestock::query()
            ->where('store_id', $store->id)
            ->where('status', 'aktif')
            ->where('stok', '>', 0);

        $availableLivestockCount = (clone $availableLivestock)->count();
        $availableIndividualCount = (clone $availableLivestock)->where('mode', 'individual')->count();
        $availableBatchCount = (clone $availableLivestock)->where('mode', 'batch')->count();

        $products = LivestockProduct::query()
            ->where('store_id', $store->id)
            ->get();

        $almostExpiredProducts = $products
            ->filter(fn (LivestockProduct $product): bool => $product->status === 'hampir_kedaluwarsa')
            ->values();

        $lowStockProducts = $products
            ->filter(fn (LivestockProduct $product): bool => (float) $product->stok <= 10)
            ->values();

        $lowStockBatchLivestock = Livestock::query()
            ->where('store_id', $store->id)
            ->where('mode', 'batch')
            ->where('status', 'aktif')
            ->where('stok', '<=', 10)
            ->with('commodityType')
            ->get();

        // Menghitung sertifikat yang menunggu verifikasi
        $pendingContestCount = LivestockContestHistory::query()
            ->where('status', 'pending')
            ->whereHas('livestock', fn ($query) => $query->where('store_id', $store->id))
            ->count();

        // Menghitung pesanan yang perlu dikonfirmasi
        $pendingOrderCount = Order::query()
            ->where('store_id', $store->id)
            ->where('status', 'menunggu_konfirmasi')
            ->count();

        // Menghitung pendapatan bulan ini dan bulan sebelumnya
        $currentMonth = now()->startOfMonth();
        $previousMonth = $currentMonth->copy()->subMonthNoOverflow();

        $dailyIncome = $balances->netTotalsByCompletionDay(
            $store->id,
            $previousMonth->copy()->startOfMonth(),
            $currentMonth->copy()->addMonthNoOverflow()->startOfMonth()
        );

        $monthlyTotals = [];

        foreach ($dailyIncome as $dailyTotal) {
            $monthKey = Carbon::parse($dailyTotal->completion_day)->format('Y-m');

            $monthlyTotals[$monthKey] = ($monthlyTotals[$monthKey] ?? 0) + (int) $dailyTotal->net;
        }

        $currentIncome = $monthlyTotals[$currentMonth->format('Y-m')] ?? 0;
        $previousIncome = $monthlyTotals[$previousMonth->format('Y-m')] ?? 0;

        $previousMonthName = $previousMonth->locale('id')->translatedFormat('F');

        $incomeChangeNote = $previousIncome > 0
            ? sprintf(
                '%+d%% dari %s',
                (int) round(($currentIncome - $previousIncome) / $previousIncome * 100),
                $previousMonthName
            )
            : 'Belum ada data bulan lalu';

        // Data ringkasan dashboard
        $summary = [
            [
                'label' => 'Pesanan perlu dikonfirmasi',
                'value' => $pendingOrderCount.' pesanan',
                'note' => $pendingOrderCount > 0 ? 'Segera periksa pesanan baru' : 'Tidak ada pesanan baru',
                'tone' => 'amber',
                'icon' => '!',
            ],
            [
                'label' => 'Pendapatan '.$currentMonth->locale('id')->translatedFormat('F'),
                'value' => 'Rp '.number_format($currentIncome, 0, ',', '.'),
                'note' => $incomeChangeNote,
                'tone' => 'green',
                'icon' => 'Rp',
            ],
            [
                'label' => 'Ternak hidup tersedia',
                'value' => "{$availableLivestockCount} data",
                'note' => "{$availableIndividualCount} individu · {$availableBatchCount} batch",
                'tone' => 'blue',
                'icon' => (string) $availableLivestockCount,
            ],
            [
                'label' => 'Produk hampir kedaluwarsa',
                'value' => $almostExpiredProducts->count().' produk',
                'note' => 'Periksa stok dalam 3 hari',
                'tone' => 'red',
                'icon' => $almostExpiredProducts->count() > 0 ? '!' : '0',
            ],
        ];

        // Daftar tindakan yang perlu diperhatikan penjual
        $actions = [];

        if ($almostExpiredProducts->isNotEmpty()) {
            $actions[] = [
                'title' => $almostExpiredProducts->count().' produk kedaluwarsa dalam 3 hari',
                'description' => $almostExpiredProducts
                    ->take(2)
                    ->map(fn (LivestockProduct $product): string => $product->commodityType->name)
                    ->implode(', '),
                'action' => 'Periksa',
                'tone' => 'red',
                'href' => route('seller.hasil-ternak.index'),
            ];
        }

        if ($lowStockBatchLivestock->isNotEmpty()) {
            $actions[] = [
                'title' => $lowStockBatchLivestock->count().' ternak batch memiliki stok rendah',
                'description' => $lowStockBatchLivestock
                    ->take(2)
                    ->map(fn (Livestock $livestock): string => $livestock->nama_kode ?: $livestock->commodityType->name)
                    ->implode(', '),
                'action' => 'Kelola',
                'tone' => 'blue',
                'href' => route('seller.ternak.index'),
            ];
        }

        if ($lowStockProducts->isNotEmpty()) {
            $actions[] = [
                'title' => $lowStockProducts->count().' produk memiliki stok rendah',
                'description' => $lowStockProducts
                    ->take(2)
                    ->map(fn (LivestockProduct $product): string => $product->commodityType->name)
                    ->implode(', '),
                'action' => 'Kelola',
                'tone' => 'blue',
                'href' => route('seller.hasil-ternak.index'),
            ];
        }

        if ($pendingContestCount > 0) {
            $actions[] = [
                'title' => "{$pendingContestCount} sertifikat menunggu verifikasi",
                'description' => 'Riwayat kontes ternak menunggu verifikasi',
                'action' => 'Lihat',
                'tone' => 'green',
                'href' => route('seller.ternak.index'),
            ];
        }

        // Menyiapkan grafik pendapatan enam bulan
        $monthLabels = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $chartMonths = collect(range(5, 0))
            ->map(fn (int $offset): Carbon => $currentMonth->copy()->subMonthsNoOverflow($offset));

        $maxMonthlyTotal = $chartMonths
            ->map(fn (Carbon $month): int => $monthlyTotals[$month->format('Y-m')] ?? 0)
            ->max() ?? 0;

        $chart = $chartMonths->map(function (Carbon $month) use (
            $monthlyTotals,
            $maxMonthlyTotal,
            $monthLabels
        ): array {
            $amount = $monthlyTotals[$month->format('Y-m')] ?? 0;

            $formattedAmount = $amount === 0
                ? 'Rp 0'
                : ($amount >= 1000000
                    ? 'Rp '.number_format((int) round($amount / 1000000)).' jt'
                    : 'Rp '.number_format((int) round($amount / 1000)).' rb');

            return [
                'month' => $monthLabels[(int) $month->format('n')],
                'amount' => $formattedAmount,
                'height' => $maxMonthlyTotal > 0
                    ? max(4, (int) round($amount / $maxMonthlyTotal * 100))
                    : 4,
            ];
        })->all();

        // Label status pesanan
        $statusLabels = [
            'menunggu_konfirmasi' => 'Menunggu konfirmasi',
            'dikonfirmasi' => 'Dikonfirmasi',
            'diproses' => 'Diproses',
            'dikirim' => 'Dikirim',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ];

        $statusTones = [
            'menunggu_konfirmasi' => 'amber',
            'dikonfirmasi' => 'blue',
            'diproses' => 'blue',
            'dikirim' => 'blue',
            'selesai' => 'green',
            'ditolak' => 'red',
            'dibatalkan' => 'red',
        ];

        $paymentLabels = [
            'transfer_bank' => 'Transfer Bank',
            'qris' => 'QRIS',
            'cod' => 'COD',
        ];

        // Mengambil lima pesanan terbaru
        $orders = Order::query()
            ->where('store_id', $store->id)
            ->with(['buyer', 'items'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (Order $order) use (
                $statusLabels,
                $statusTones,
                $paymentLabels
            ): array {
                $quantity = $order->items->count() > 1
                    ? $order->items->count().' barang'
                    : rtrim(rtrim(number_format((float) $order->jumlah, 2, '.', ''), '0'), '.').' '.($order->satuan ?? '');

                return [
                    'id' => $order->id,
                    'product' => $order->nama_item,
                    'order_code' => $order->nomor_order,
                    'quantity' => trim($quantity),
                    'buyer' => $order->buyer?->name ?? 'Pembeli',
                    'location' => trim($order->kota_kabupaten_penerima.', '.$order->provinsi_penerima, ', '),
                    'method' => $paymentLabels[$order->metode_bayar] ?? $order->metode_bayar,
                    'status' => $statusLabels[$order->status] ?? ucfirst($order->status),
                    'tone' => $statusTones[$order->status] ?? 'blue',
                    'total' => 'Rp '.number_format((int) round((float) $order->total_harga), 0, ',', '.'),
                ];
            });

        return view('seller.dasbor.index', [
            'store' => $store,
            'ownerName' => $store->owner->name,
            'summary' => $summary,
            'chart' => $chart,
            'actions' => $actions,
            'orders' => $orders,
            'almostExpiredProducts' => $almostExpiredProducts,
            'lowStockBatchLivestock' => $lowStockBatchLivestock,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}

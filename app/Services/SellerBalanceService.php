<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class SellerBalanceService
{
    public function completedOrders(int $storeId, ?Carbon $month = null): Collection
    {
        $completionDate = DB::table('order_status_histories')
            ->select('created_at')
            ->whereColumn('order_id', 'orders.id')
            ->where('status', 'selesai')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(1);

        $dateExpression = 'COALESCE((' . $completionDate->toSql() . '), orders.updated_at)';

        $query = DB::table('orders')
            ->select('orders.*')
            ->selectRaw(
                $dateExpression . ' as completed_at',
                $completionDate->getBindings()
            )
            ->where('orders.store_id', $storeId)
            ->where('orders.status', 'selesai');

        if ($month !== null) {
            $query
                ->whereRaw(
                    'DATE(' . $dateExpression . ') >= ?',
                    [
                        ...$completionDate->getBindings(),
                        $month->copy()->startOfMonth()->toDateString(),
                    ]
                )
                ->whereRaw(
                    'DATE(' . $dateExpression . ') < ?',
                    [
                        ...$completionDate->getBindings(),
                        $month->copy()->addMonthNoOverflow()->startOfMonth()->toDateString(),
                    ]
                );
        }

        return $query
            ->orderByDesc('completed_at')
            ->get()
            ->map(function (object $order): object {
                $order->completed_at = Carbon::parse($order->completed_at);

                // Pendapatan peternak = subtotal barang + ongkir.
                // Untuk pesanan lama, subtotal_harga sudah berisi total lama
                // dan shipping_cost bernilai 0.
                $subtotal = (float) ($order->subtotal_harga ?? $order->total_harga ?? 0);
                $ongkir = (float) ($order->shipping_cost ?? 0);

                $order->gross = (int) round($subtotal + $ongkir);

                // Biaya layanan platform dibayar pembeli.
                // Nilai ini hanya dicatat, bukan dipotong dari pendapatan peternak.
                $order->fee = (int) round((float) ($order->service_fee ?? 0));

                // Pendapatan bersih peternak tidak dikurangi biaya platform.
                $order->net = $order->gross;

                return $order;
            });
    }

    public function summarize(iterable $orders): array
    {
        $summary = [
            'gross' => 0,
            'fee' => 0,
            'net' => 0,
            'count' => 0,
        ];

        foreach ($orders as $order) {
            $summary['gross'] += $order->gross;
            $summary['fee'] += $order->fee;
            $summary['net'] += $order->net;
            $summary['count']++;
        }

        return $summary;
    }

    public function withdrawableOrders(int $storeId): Collection
    {
        return $this->completedOrders($storeId)
            ->filter(
                fn (object $order): bool =>
                    $order->metode_bayar !== 'cod'
                    && $order->status_bayar === 'sah'
            )
            ->values();
    }

    public function withdrawableNet(int $storeId): int
    {
        return $this->summarize(
            $this->withdrawableOrders($storeId)
        )['net'];
    }

    public function netTotalsByCompletionDay(
        int $storeId,
        Carbon $from,
        Carbon $to
    ): Collection {
        $completionDate = DB::table('order_status_histories')
            ->select('created_at')
            ->whereColumn('order_id', 'orders.id')
            ->where('status', 'selesai')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(1);

        $completedOrders = DB::table('orders')
            ->select(
                'orders.subtotal_harga',
                'orders.shipping_cost'
            )
            ->selectRaw(
                'COALESCE((' . $completionDate->toSql() . '), orders.updated_at) as completed_at',
                $completionDate->getBindings()
            )
            ->where('orders.store_id', $storeId)
            ->where('orders.status', 'selesai');

        return DB::query()
            ->fromSub($completedOrders, 'completed_orders')
            ->selectRaw('DATE(completed_at) as completion_day')
            ->selectRaw(
                'SUM(ROUND(COALESCE(subtotal_harga, 0) + COALESCE(shipping_cost, 0), 0)) as net'
            )
            ->whereRaw('DATE(completed_at) >= ?', [
                $from->toDateString(),
            ])
            ->whereRaw('DATE(completed_at) < ?', [
                $to->toDateString(),
            ])
            ->groupByRaw('DATE(completed_at)')
            ->get();
    }
}
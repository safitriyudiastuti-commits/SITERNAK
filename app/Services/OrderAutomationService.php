<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Notifications\OrderAutomaticallyCancelled;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderAutomationService
{
    public function cancelUnresponsivePendingOrders(): int
    {
        $hours = (int) config('siternak.order_auto_cancel_pending_hours', 24);
        $cutoff = now()->subHours($hours);
        $orders = Order::query()
            ->where('status', 'menunggu_konfirmasi')
            ->where('created_at', '<', $cutoff)
            ->select('id');

        return $this->processCandidates($orders, 'batalkan-pesanan-tidak-direspons', function (int $orderId) use ($cutoff, $hours): bool {
            $order = DB::transaction(function () use ($orderId, $cutoff, $hours): ?Order {
                $order = Order::query()->lockForUpdate()->find($orderId);

                if (! $order || $order->status !== 'menunggu_konfirmasi' || ! $order->created_at->lt($cutoff)) {
                    return null;
                }

                app(OrderStockService::class)->restore($order);
                $order->update(['status' => 'dibatalkan']);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'status' => 'dibatalkan',
                    'keterangan' => "Dibatalkan otomatis: peternak tidak merespons dalam {$hours} jam. Stok barang dikembalikan.",
                    'created_at' => now(),
                ]);

                return $order->load(['buyer', 'store.owner']);
            });

            if (! $order) {
                return false;
            }

            $this->notifyCancellation($order, "peternak tidak merespons dalam {$hours} jam");

            return true;
        });
    }

    public function cancelUnpaidConfirmedOrders(): int
    {
        $hours = (int) config('siternak.order_auto_cancel_unpaid_hours', 24);
        $cutoff = now()->subHours($hours);
        $orders = $this->pastStatusDeadlineQuery('dikonfirmasi', $cutoff)
            ->where('orders.status', 'dikonfirmasi')
            ->where('orders.metode_bayar', '!=', 'cod')
            ->where('orders.status_bayar', 'belum')
            ->select('orders.id');

        return $this->processCandidates($orders, 'batalkan-pesanan-belum-dibayar', function (int $orderId) use ($cutoff, $hours): bool {
            $order = DB::transaction(function () use ($orderId, $cutoff, $hours): ?Order {
                $order = Order::query()->lockForUpdate()->find($orderId);

                if (! $order
                    || $order->status !== 'dikonfirmasi'
                    || $order->metode_bayar === 'cod'
                    || $order->status_bayar !== 'belum'
                    || ! $this->statusDeadlinePassed($order, 'dikonfirmasi', $cutoff)) {
                    return null;
                }

                app(OrderStockService::class)->restore($order);
                $order->update(['status' => 'dibatalkan']);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'status' => 'dibatalkan',
                    'keterangan' => "Dibatalkan otomatis: pembayaran belum dilakukan dalam {$hours} jam. Stok barang dikembalikan.",
                    'created_at' => now(),
                ]);

                return $order->load(['buyer', 'store.owner']);
            });

            if (! $order) {
                return false;
            }

            $this->notifyCancellation($order, "pembayaran belum dilakukan dalam {$hours} jam");

            return true;
        });
    }

    public function completeShippedOrders(): int
    {
        $days = (int) config('siternak.order_auto_complete_shipped_days', 7);
        $cutoff = now()->subDays($days);
        $orders = $this->pastStatusDeadlineQuery('dikirim', $cutoff)
            ->where('orders.status', 'dikirim')
            ->select('orders.id');

        return $this->processCandidates($orders, 'selesaikan-pesanan-otomatis', function (int $orderId) use ($cutoff, $days): bool {
            $order = DB::transaction(function () use ($orderId, $cutoff, $days): ?Order {
                $order = Order::query()->lockForUpdate()->find($orderId);

                if (! $order || $order->status !== 'dikirim' || ! $this->statusDeadlinePassed($order, 'dikirim', $cutoff)) {
                    return null;
                }

                $order->update([
                    'status' => 'selesai',
                    'diterima_at' => now(),
                ]);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'status' => 'selesai',
                    'keterangan' => "Dikonfirmasi otomatis: pembeli tidak mengonfirmasi dalam {$days} hari.",
                    'created_at' => now(),
                ]);

                return $order;
            });

            return $order !== null;
        });
    }

    private function processCandidates(Builder $orders, string $rule, callable $process): int
    {
        $processed = 0;
        $orders->orderBy('id')->chunkById(100, function ($batch) use (&$processed, $rule, $process): void {
            foreach ($batch as $candidate) {
                try {
                    if ($process((int) $candidate->id)) {
                        $processed++;
                    }
                } catch (Throwable $exception) {
                    Log::error('Gagal memproses aturan otomatis pesanan.', [
                        'rule' => $rule,
                        'order_id' => $candidate->id,
                        'exception' => $exception->getMessage(),
                    ]);
                }
            }
        });

        return $processed;
    }

    private function pastStatusDeadlineQuery(string $status, Carbon $cutoff): Builder
    {
        $statusDate = DB::table('order_status_histories')
            ->select('created_at')
            ->whereColumn('order_id', 'orders.id')
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(1);
        $dateExpression = 'COALESCE(('.$statusDate->toSql().'), orders.updated_at)';

        return Order::query()->whereRaw($dateExpression.' < ?', [...$statusDate->getBindings(), $cutoff]);
    }

    private function statusDeadlinePassed(Order $order, string $status, Carbon $cutoff): bool
    {
        $statusAt = OrderStatusHistory::query()
            ->where('order_id', $order->id)
            ->where('status', $status)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('created_at');
        $changedAt = $statusAt !== null ? Carbon::parse($statusAt) : $order->updated_at;

        return $changedAt !== null && $changedAt->lt($cutoff);
    }

    private function notifyCancellation(Order $order, string $reason): void
    {
        $notification = new OrderAutomaticallyCancelled($order, $reason);

        foreach ([$order->buyer, $order->store?->owner] as $recipient) {
            if (! $recipient) {
                continue;
            }

            try {
                $recipient->notify($notification);
            } catch (Throwable $exception) {
                Log::error('Gagal mengirim notifikasi pembatalan otomatis pesanan.', [
                    'order_id' => $order->id,
                    'recipient_id' => $recipient->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }
}

<?php

namespace App\Http\Controllers\Seller;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Store;
use App\Notifications\CodPaymentConfirmed;
use App\Notifications\OrderCancelledBySeller;
use App\Notifications\ShipmentPreparationStarted;
use App\Services\OrderStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const STATUSES = [
        'menunggu_konfirmasi',
        'dikonfirmasi',
        'diproses',
        'dikirim',
        'selesai',
        'ditolak',
        'dibatalkan',
    ];

    private const STATUS_LABELS = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        $store = $this->activeStore($request);

        $terminalStatuses = ['selesai', 'ditolak', 'dibatalkan'];

        $scopedOrders = Order::query()
            ->where('store_id', $store->id);

        $counts = [
            'semua' => (clone $scopedOrders)->count(),

            'menunggu_konfirmasi' => (clone $scopedOrders)
                ->where('status', 'menunggu_konfirmasi')
                ->count(),

            'dikonfirmasi' => (clone $scopedOrders)
                ->where('status', 'dikonfirmasi')
                ->where('status_bayar', 'belum')
                ->count(),

            'diproses' => (clone $scopedOrders)
                ->where('status', 'diproses')
                ->count(),

            'dikirim' => (clone $scopedOrders)
                ->where('status', 'dikirim')
                ->count(),

            'menunggu_verifikasi_bayar' => (clone $scopedOrders)
                ->where('status_bayar', 'menunggu_verifikasi')
                ->whereNotIn('status', $terminalStatuses)
                ->count(),

            'lunas' => (clone $scopedOrders)
                ->where('status_bayar', 'sah')
                ->whereNotIn('status', $terminalStatuses)
                ->count(),

            'selesai' => (clone $scopedOrders)
                ->where('status', 'selesai')
                ->count(),

            'ditolak' => (clone $scopedOrders)
                ->where('status', 'ditolak')
                ->count(),

            'dibatalkan' => (clone $scopedOrders)
                ->where('status', 'dibatalkan')
                ->count(),
        ];

        $tab = $request->query('tab');

        $tab = is_string($tab) && array_key_exists($tab, $counts)
            ? $tab
            : 'semua';

        $query = (clone $scopedOrders)
            ->with([
                'buyer',
                'livestock' => fn ($relation) => $relation->where('store_id', $store->id),
                'livestockProduct' => fn ($relation) => $relation->where('store_id', $store->id),
            ])
            ->latest();

        match ($tab) {
            'menunggu_konfirmasi' => $query->where('status', 'menunggu_konfirmasi'),

            'dikonfirmasi' => $query
                ->where('status', 'dikonfirmasi')
                ->where('status_bayar', 'belum'),

            'diproses' => $query->where('status', 'diproses'),

            'dikirim' => $query->where('status', 'dikirim'),

            'menunggu_verifikasi_bayar' => $query
                ->where('status_bayar', 'menunggu_verifikasi')
                ->whereNotIn('status', $terminalStatuses),

            'lunas' => $query
                ->where('status_bayar', 'sah')
                ->whereNotIn('status', $terminalStatuses),

            'selesai' => $query->where('status', 'selesai'),

            'ditolak' => $query->where('status', 'ditolak'),

            'dibatalkan' => $query->where('status', 'dibatalkan'),

            default => null,
        };

        $orders = $query->paginate(10)->appends(['tab' => $tab]);

        $normalizeCity = static function (?string $city): string {
            $city = mb_strtolower(trim((string) $city));
            $city = preg_replace('/^(kota|kabupaten|kab\.?)\s+/u', '', $city) ?? $city;

            return trim($city);
        };

        $storeCity = $normalizeCity($store->city);

        $orders->getCollection()->each(function (Order $order) use ($normalizeCity, $storeCity): void {
            $recipientCity = $normalizeCity($order->kota_kabupaten_penerima);

            $order->setAttribute(
                'cod_same_city',
                $order->metode_bayar === 'cod'
                    && $storeCity !== ''
                    && $recipientCity !== ''
                    && $storeCity === $recipientCity
            );
        });

        return view('seller.pesanan.index', [
            'orders' => $orders,
            'statusLabels' => self::STATUS_LABELS,
            'counts' => $counts,
            'tab' => $tab,
            'store' => $store,
        ]);
    }

    public function show(Request $request, int $order): View
    {
        $store = $this->activeStore($request);

        $order = Order::query()
            ->where('store_id', $store->id)
            ->with([
                'buyer',
                'livestock',
                'livestockProduct.commodityType',
                'statusHistories.actor',
            ])
            ->findOrFail($order);

        return view('seller.pesanan.show', [
            'order' => $order,
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    public function confirm(Request $request, int $order): RedirectResponse
    {
        $orderId = $this->transition(
            $request,
            $order,
            'dikonfirmasi',
            'Penjual mengonfirmasi pesanan.'
        );

        return redirect()
            ->route('seller.pesanan.show', $orderId)
            ->with('success', 'Pesanan berhasil dikonfirmasi.');
    }

    public function reject(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $orderId = $this->transition(
            $request,
            $order,
            'ditolak',
            'Penjual menolak pesanan. Alasan: '.$data['alasan_penolakan'],
            $data['alasan_penolakan']
        );

        return redirect()
            ->route('seller.pesanan.show', $orderId)
            ->with('success', 'Pesanan berhasil ditolak.');
    }

    public function confirmCod(Request $request, int $order): RedirectResponse
    {
        $store = $this->activeStore($request);

        $orderId = DB::transaction(function () use ($request, $store, $order): int {
            $order = Order::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($order);

            if (
                $order->metode_bayar !== 'cod'
                || $order->status !== 'dikonfirmasi'
                || $order->status_bayar !== 'belum'
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran COD ini tidak dapat dikonfirmasi.',
                ]);
            }

            $order->update(['status_bayar' => 'sah']);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'status' => $order->status,
                'keterangan' => 'Pembayaran COD dikonfirmasi peternak',
                'created_at' => now(),
            ]);

            $order->buyer->notify(new CodPaymentConfirmed($order));

            return $order->id;
        });

        return redirect()
            ->route('seller.pesanan.show', $orderId)
            ->with('success', 'Pembayaran COD berhasil dikonfirmasi.');
    }

    public function prepareShipment(Request $request, int $order): RedirectResponse
    {
        $store = $this->activeStore($request);

        $orderId = DB::transaction(function () use ($request, $store, $order): int {
            $order = Order::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($order);

            if ($order->status !== 'dikonfirmasi' || $order->status_bayar !== 'sah') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan harus sudah dikonfirmasi dan pembayarannya sah sebelum disiapkan untuk pengiriman.',
                ]);
            }

            $order->update(['status' => 'diproses']);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'status' => 'diproses',
                'keterangan' => 'Peternak menyiapkan pesanan untuk dikirim.',
                'created_at' => now(),
            ]);

            $order->buyer->notify(new ShipmentPreparationStarted($order));

            return $order->id;
        });

        return redirect()
            ->route('seller.pesanan.show', $orderId)
            ->with('success', 'Pesanan berhasil disiapkan untuk pengiriman.');
    }

    public function markShipped(Request $request, int $order): RedirectResponse
    {
        $store = $this->activeStore($request);

        $orderId = DB::transaction(function () use ($request, $store, $order): int {
            $order = Order::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($order);

            if ($order->status !== 'diproses' || $order->status_bayar !== 'sah') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan hanya dapat ditandai dikirim setelah diproses dan pembayarannya sah.',
                ]);
            }

            $order->update([
                'status' => 'dikirim',
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'status' => 'dikirim',
                'keterangan' => 'Peternak menandai pesanan telah dikirim kepada pembeli.',
                'created_at' => now(),
            ]);

            return $order->id;
        });

        return redirect()
            ->route('seller.pesanan.show', $orderId)
            ->with('success', 'Pesanan berhasil ditandai sudah dikirim.');
    }

    public function cancel(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.max' => 'Alasan pembatalan maksimal 1000 karakter.',
        ]);

        $store = $this->activeStore($request);

        $orderId = DB::transaction(function () use ($request, $store, $order, $data): int {
            $order = Order::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($order);

            if (! in_array($order->status, ['dikonfirmasi', 'diproses'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan hanya dapat dibatalkan saat dikonfirmasi atau diproses.',
                ]);
            }

            if (
                $order->metode_bayar !== 'cod'
                && in_array($order->status_bayar, ['menunggu_verifikasi', 'sah'], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran sudah masuk. Hubungi admin untuk pembatalan dan pengembalian dana.',
                ]);
            }

            app(OrderStockService::class)->restore($order);

            $order->update(['status' => 'dibatalkan']);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'status' => 'dibatalkan',
                'keterangan' => 'Penjual membatalkan pesanan. Alasan: '.$data['alasan_pembatalan'].' Stok barang dikembalikan.',
                'created_at' => now(),
            ]);

            $order->buyer->notify(new OrderCancelledBySeller($order, $data['alasan_pembatalan']));

            return $order->id;
        });

        return redirect()
            ->route('seller.pesanan.show', $orderId)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    private function transition(
        Request $request,
        int $orderId,
        string $status,
        string $historyDescription,
        ?string $rejectionReason = null
    ): int {
        $store = $this->activeStore($request);

        return DB::transaction(function () use (
            $request,
            $store,
            $orderId,
            $status,
            $historyDescription,
            $rejectionReason
        ): int {
            $order = Order::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ($order->status !== 'menunggu_konfirmasi') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan ini sudah tidak menunggu konfirmasi.',
                ]);
            }

            $changes = ['status' => $status];

            if ($rejectionReason !== null) {
                $changes['alasan_penolakan'] = $rejectionReason;
            }

            $order->update($changes);

            if ($status === 'ditolak') {
                app(OrderStockService::class)->restore($order);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'status' => $status,
                'keterangan' => $historyDescription,
                'created_at' => now(),
            ]);

            return $order->id;
        });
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
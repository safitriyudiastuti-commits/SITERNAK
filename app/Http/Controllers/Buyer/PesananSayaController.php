<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Livestock;
use App\Models\LivestockProduct;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananSayaController extends Controller
{
    /** Menampilkan daftar pesanan pembeli. */
    public function index(Request $request)
    {
        $statusValid = [
            'menunggu_konfirmasi',
            'dikonfirmasi',
            'diproses',
            'dikirim',
            'selesai',
            'ditolak',
            'dibatalkan',
        ];

        $query = Order::with(['items', 'store'])
            ->where('buyer_id', Auth::id())
            ->latest();

        if ($request->filled('status') && in_array($request->status, $statusValid, true)) {
            $query->where('status', $request->status);
        }

        $pesanan = $query->paginate(10)->withQueryString();

        return view('buyer.pesanan.index', compact('pesanan'));
    }

    /**
     * Menampilkan detail dan riwayat pesanan.
     */
    public function show($id)
    {
        $pesanan = Order::with([
            'store',
            'items',
            'livestock',
            'livestockProduct',
            'payment',
            'review',
            'statusHistories.actor',
        ])
            ->where('buyer_id', Auth::id())
            ->findOrFail($id);

        return view('buyer.pesanan.show', compact('pesanan'));
    }

    return view('buyer.pesanan.show', compact('pesanan'));
}

    /** Membatalkan seluruh pesanan yang masih menunggu konfirmasi. */
    public function batalkan(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id): void {
            // Kunci pesanan agar pembatalan tidak bersamaan dengan konfirmasi peternak.
            $pesanan = Order::where('buyer_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($pesanan->status !== 'menunggu_konfirmasi') {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan hanya dapat dibatalkan sebelum dikonfirmasi peternak.',
                ]);
            }

            // Pembatalan mandiri hanya untuk pesanan yang belum dibayar.
            // Status lain perlu ditangani lewat alur pengembalian dana.
            $statusBayar = strtolower((string) $pesanan->status_bayar);
            if (! in_array($statusBayar, ['', 'belum_dibayar', 'belum'], true)) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Pesanan yang pembayarannya sudah diproses tidak dapat dibatalkan lewat tombol ini. Hubungi penjual untuk bantuan.',
                ]);
            }

            $items = $pesanan->items()->orderBy('id')->get();

            if ($items->isEmpty()) {
                // Pesanan lama sebelum order_items dibuat menyimpan barang langsung di orders.
                $items = collect([$pesanan]);
            }

            foreach ($items as $item) {
                if ($item->livestock_product_id) {
                    $produk = LivestockProduct::whereKey($item->livestock_product_id)
                        ->lockForUpdate()
                        ->first();

                    if ($produk) {
                        $produk->stok = (float) $produk->stok + (float) $item->jumlah;
                        $produk->save();
                    }

                    continue;
                }

                if ($item->livestock_id) {
                    $ternak = Livestock::whereKey($item->livestock_id)
                        ->lockForUpdate()
                        ->first();

                    if ($ternak) {
                        $ternak->stok = (int) round((float) $ternak->stok + (float) $item->jumlah);

                        if ($ternak->mode === 'individual') {
                            $ternak->status = 'aktif';
                        }

                        $ternak->save();
                    }
                }
            }

            $pesanan->update(['status' => 'dibatalkan']);

            OrderStatusHistory::create([
                'order_id' => $pesanan->id,
                'actor_id' => $request->user()->id,
                'status' => 'dibatalkan',
                'keterangan' => 'Pembeli membatalkan pesanan sebelum dikonfirmasi peternak. Stok barang dikembalikan.',
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('buyer.pesanan.show', $id)
            ->with('success', 'Pesanan berhasil dibatalkan. Stok barang telah dikembalikan.');
    }

    /** Mengonfirmasi pesanan telah diterima. */
    public function konfirmasiDiterima($id)
    {
        $pesanan = DB::transaction(function () use ($id) {
            $pesanan = Order::where('buyer_id', Auth::id())
                ->lockForUpdate()
                ->findOrFail($id);

            if ($pesanan->status !== 'dikirim') {
                abort(422, 'Pesanan belum dapat dikonfirmasi diterima.');
            }

            $pesanan->update([
                'status' => 'selesai',
                'diterima_at' => now(),
            ]);

            OrderStatusHistory::create([
                'order_id' => $pesanan->id,
                'actor_id' => Auth::id(),
                'status' => 'selesai',
                'keterangan' => 'Pembeli mengonfirmasi pesanan telah diterima.',
                'created_at' => now(),
            ]);

            return $pesanan;
        });

        return redirect()
            ->route('buyer.pesanan.show', $pesanan->id)
            ->with('success', 'Pesanan berhasil dikonfirmasi telah diterima.');
    }
}

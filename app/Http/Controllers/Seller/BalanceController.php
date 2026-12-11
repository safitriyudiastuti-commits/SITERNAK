<?php

namespace App\Http\Controllers\Seller;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Withdrawal;
use App\Services\SellerBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BalanceController extends Controller
{
    public function index(Request $request, SellerBalanceService $balances): View
    {
        $store = $this->activeStore($request);
        $lifetime = $balances->summarize($balances->completedOrders($store->id));
        $paidOut = Withdrawal::query()->where('store_id', $store->id)->where('status', 'selesai')->sum('jumlah');
        $processing = Withdrawal::query()->where('store_id', $store->id)->whereIn('status', ['menunggu', 'diproses'])->sum('jumlah');
        $withdrawn = Withdrawal::query()->where('store_id', $store->id)->whereIn('status', ['menunggu', 'diproses', 'selesai'])->sum('jumlah');

        return view('seller.saldo.index', [
            'store' => $store,
            'lifetime' => $lifetime,
            'paidOut' => (int) $paidOut,
            'processing' => (int) $processing,
            'availableBalance' => max(0, $lifetime['net'] - (int) $withdrawn),
            'withdrawals' => Withdrawal::query()->where('store_id', $store->id)->latest()->paginate(10),
        ]);
    }

    public function withdraw(Request $request, SellerBalanceService $balances): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:50000'],
            'metode' => ['required', 'in:bank,ewallet'],
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'digits_between:5,30'],
            'atas_nama' => ['required', 'string', 'max:150'],
        ], [
            'jumlah.min' => 'Penarikan minimum adalah Rp50.000.',
            'nomor_rekening.digits_between' => 'Nomor rekening harus berupa 5 sampai 30 digit angka.',
        ]);
        $store = $this->activeStore($request);

        DB::transaction(function () use ($request, $store, $data, $balances): void {
            $lockedStore = Store::query()
                ->where('user_id', $request->user()->id)
                ->where('status', StoreStatus::Active->value)
                ->lockForUpdate()
                ->findOrFail($store->id);

            if (Withdrawal::query()->where('store_id', $lockedStore->id)->where('status', 'menunggu')->exists()) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Masih ada penarikan yang menunggu persetujuan.',
                ]);
            }

            $net = $balances->summarize($balances->completedOrders($lockedStore->id))['net'];
            $reserved = (int) Withdrawal::query()
                ->where('store_id', $lockedStore->id)
                ->whereIn('status', ['menunggu', 'diproses', 'selesai'])
                ->sum('jumlah');
            $available = max(0, $net - $reserved);

            if ((int) $data['jumlah'] > $available) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah penarikan melebihi saldo tersedia Rp'.number_format($available, 0, ',', '.').'.',
                ]);
            }

            Withdrawal::query()->create([
                'store_id' => $lockedStore->id,
                'user_id' => $request->user()->id,
                'jumlah' => (int) $data['jumlah'],
                'metode' => $data['metode'],
                'nama_bank' => $data['nama_bank'],
                'nomor_rekening' => $data['nomor_rekening'],
                'atas_nama' => $data['atas_nama'],
                'status' => 'menunggu',
            ]);
        });

        return redirect()->route('seller.saldo.index')->with('success', 'Permintaan penarikan berhasil dikirim.');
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

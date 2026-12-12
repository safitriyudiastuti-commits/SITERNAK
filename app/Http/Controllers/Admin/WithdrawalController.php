<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Notifications\WithdrawalStatusUpdated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class WithdrawalController extends Controller
{
    private const STATUSES = ['menunggu', 'diproses', 'selesai', 'ditolak'];

    public function index(Request $request): View
    {
        $requested = $request->query('status', 'menunggu');
        $status = is_string($requested) && in_array($requested, self::STATUSES, true) ? $requested : 'menunggu';
        $counts = array_merge(array_fill_keys(self::STATUSES, 0), Withdrawal::query()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all());
        $withdrawals = Withdrawal::query()
            ->with(['store', 'user'])
            ->where('status', $status)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.penarikan.index', compact('status', 'counts', 'withdrawals'));
    }

    public function update(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:diproses,selesai,ditolak'],
            'catatan_admin' => ['required', 'string', 'max:1000'],
        ], [
            'catatan_admin.required' => 'Catatan atau alasan wajib diisi.',
        ]);

        $updatedWithdrawal = DB::transaction(function () use ($request, $withdrawal, $data): Withdrawal {
            $locked = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);
            $allowed = match ($locked->status) {
                'menunggu' => ['diproses', 'ditolak'],
                'diproses' => ['selesai', 'ditolak'],
                default => [],
            };

            if (! in_array($data['status'], $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'Status penarikan ini sudah tidak dapat diubah ke pilihan tersebut.']);
            }

            $locked->update([
                'status' => $data['status'],
                'catatan_admin' => $data['catatan_admin'],
                'diproses_oleh' => $request->user()->id,
                'diproses_at' => now(),
            ]);

            return $locked;
        });

        try {
            $updatedWithdrawal->user->notify(new WithdrawalStatusUpdated($updatedWithdrawal));
        } catch (Throwable $exception) {
            Log::error('Gagal mengirim notifikasi perubahan status penarikan.', [
                'withdrawal_id' => $updatedWithdrawal->id,
                'exception' => $exception->getMessage(),
            ]);
        }

        return redirect()->route('admin.penarikan.index', ['status' => $data['status']])->with('success', 'Status penarikan berhasil diperbarui.');
    }
}

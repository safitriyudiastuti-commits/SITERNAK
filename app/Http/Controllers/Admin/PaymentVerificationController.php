<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentVerificationController extends Controller
{
    private const STATUSES = [
        Payment::MENUNGGU,
        Payment::DISETUJUI,
        Payment::DITOLAK,
    ];

    public function index(Request $request)
    {
        return view(
            'admin.verifikasi-pembayaran.index',
            $this->listData($request)
        );
    }

    public function show(Request $request, Payment $payment)
    {
        abort_if(
            $payment->status === Payment::BELUM_DIBAYAR,
            404
        );

        return view(
            'admin.verifikasi-pembayaran.show',
            $this->listData($request, $payment) + [
                'payment' => $payment,
            ]
        );
    }

    public function verify(Request $request, Payment $payment)
    {
        abort_if(
            $payment->isMidtrans(),
            403,
            'Pembayaran Midtrans diverifikasi otomatis oleh sistem.'
        );

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'rejection_reason' => [
                'required_if:decision,reject',
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'rejection_reason.required_if' =>
                'Alasan penolakan wajib diisi jika menolak pembayaran.',
        ]);

        $status = $data['decision'] === 'approve'
            ? Payment::DISETUJUI
            : Payment::DITOLAK;

        DB::transaction(function () use ($payment, $request, $data, $status) {
            $payment = Payment::whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $payment->isMidtrans(),
                403,
                'Pembayaran Midtrans diverifikasi otomatis oleh sistem.'
            );

            abort_if(
                $payment->status !== Payment::MENUNGGU,
                409,
                'Pembayaran ini sudah diputuskan.'
            );

            $payment->update([
                'status' => $status,
                'decision_note' => $status === Payment::DITOLAK
                    ? $data['rejection_reason']
                    : null,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
            ]);

            if ($payment->order_id) {
                $order = Order::whereKey($payment->order_id)
                    ->lockForUpdate()
                    ->first();

                if ($order) {
                    $order->update([
                        'status_bayar' => $status === Payment::DISETUJUI
                            ? 'sah'
                            : 'belum',
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.verifikasi-pembayaran.index', [
                'status' => $status,
            ])
            ->with(
                'status',
                $status === Payment::DISETUJUI
                    ? 'Pembayaran disetujui dan pesanan ditandai lunas.'
                    : 'Pembayaran ditolak. Pembeli dapat melakukan pembayaran ulang.'
            );
    }

    public function bukti(Payment $payment)
    {
        abort_if($payment->isMidtrans(), 404);

        abort_unless(
            $payment->proof_path &&
            Storage::disk('local')->exists($payment->proof_path),
            404
        );

        return Storage::disk('local')->response(
            $payment->proof_path
        );
    }

    private function listData(
        Request $request,
        ?Payment $selected = null
    ): array {
        $tab = $request->query(
            'status',
            $selected?->status ?? Payment::MENUNGGU
        );

        if (! in_array($tab, self::STATUSES, true)) {
            $tab = Payment::MENUNGGU;
        }

        $q = trim((string) $request->query('q', ''));

        $counts = array_merge(
            array_fill_keys(self::STATUSES, 0),
            Payment::where('payment_gateway', Payment::GATEWAY_MANUAL)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all()
        );

        // Pembayaran Midtrans yang berhasil ikut dihitung sebagai disetujui.
        $counts[Payment::DISETUJUI] += Payment::where(
            'payment_gateway',
            Payment::GATEWAY_MIDTRANS
        )
            ->where('status', Payment::DISETUJUI)
            ->where('gateway_status', 'settlement')
            ->count();

        $query = Payment::where(function ($query) use ($tab) {
            $query->where(function ($manual) use ($tab) {
                $manual->where(
                    'payment_gateway',
                    Payment::GATEWAY_MANUAL
                )->where('status', $tab);
            });

            if ($tab === Payment::DISETUJUI) {
                $query->orWhere(function ($midtrans) {
                    $midtrans->where(
                        'payment_gateway',
                        Payment::GATEWAY_MIDTRANS
                    )
                        ->where('status', Payment::DISETUJUI)
                        ->where('gateway_status', 'settlement');
                });
            }
        });

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('order_number', 'like', "%{$q}%")
                    ->orWhere('buyer_name', 'like', "%{$q}%");
            });
        }

        $payments = $query
            ->when(
                $tab === Payment::MENUNGGU,
                fn ($query) => $query->orderBy('due_at', 'asc'),
                fn ($query) => $query->orderByRaw(
                    'COALESCE(paid_at, decided_at, created_at) DESC'
                )
            )
            ->paginate(10)
            ->withQueryString();

        return compact(
            'tab',
            'q',
            'counts',
            'payments'
        );
    }
}
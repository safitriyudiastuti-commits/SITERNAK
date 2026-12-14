<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Notification;
use Throwable;

class PembayaranController extends Controller
{
    /**
     * Mengatur konfigurasi Midtrans.
     */
    private function configureMidtrans(): void
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$clientKey = config('services.midtrans.client_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized');
        Config::$is3ds = (bool) config('services.midtrans.is_3ds');
    }

    /**
     * Membuat transaksi pembayaran melalui Midtrans Snap.
     */
    public function bayar(Request $request, Order $order): RedirectResponse
    {
        abort_unless(
            $order->buyer_id === $request->user()->id,
            403
        );

        abort_unless(
            in_array($order->metode_bayar, ['qris', 'transfer_bank'], true),
            403,
            'Metode pembayaran ini tidak menggunakan Midtrans.'
        );

        abort_unless(
            $order->status === 'dikonfirmasi',
            403,
            'Pesanan belum dikonfirmasi peternak.'
        );

        abort_if(
            $order->status_bayar === 'sah',
            409,
            'Pesanan ini sudah lunas.'
        );

        if (! config('services.midtrans.server_key')) {
            return back()->withErrors([
                'payment' => 'Konfigurasi Midtrans belum lengkap.',
            ]);
        }

        $payment = Payment::where('order_id', $order->id)->first();

        // Jika pembayaran sudah lunas, jangan membuat transaksi baru.
        if ($payment && $payment->status === Payment::DISETUJUI) {
            return redirect()->route('buyer.pesanan.show', $order->id);
        }

        // Jika transaksi Midtrans masih aktif, gunakan halaman pembayaran yang sama.
        if (
            $payment &&
            $payment->isMidtrans() &&
            $payment->status === Payment::MENUNGGU &&
            $payment->snap_redirect_url &&
            $payment->expires_at &&
            $payment->expires_at->isFuture()
        ) {
            return redirect()->away($payment->snap_redirect_url);
        }

        // Pembayaran manual yang masih menunggu atau sudah disetujui
        // tidak boleh diubah menjadi transaksi Midtrans.
        if (
            $payment &&
            ! $payment->isMidtrans() &&
            in_array(
                $payment->status,
                [Payment::MENUNGGU, Payment::DISETUJUI],
                true
            )
        ) {
            return back()->withErrors([
                'payment' => 'Pembayaran manual sebelumnya masih tercatat. Silakan hubungi admin.',
            ]);
        }

        $this->configureMidtrans();

        // ID transaksi harus unik meskipun pembeli melakukan pembayaran ulang.
        $midtransOrderId = 'SIT-' . $order->id . '-' . Str::upper(Str::random(12));

        $buyer = $request->user();

        $enabledPayments = $order->metode_bayar === 'qris'
            ? ['other_qris']
            : ['bank_transfer'];

        $expiresAt = now()->addDay();

        $params = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,

                // total_harga sudah mencakup subtotal, ongkir, dan biaya layanan.
                'gross_amount' => (int) round((float) $order->total_harga),
            ],

            'customer_details' => [
                'first_name' => $buyer->name ?: 'Pembeli',
                'email' => $buyer->email,
            ],

            'enabled_payments' => $enabledPayments,

            'expiry' => [
                'unit' => 'day',
                'duration' => 1,
            ],

            'callbacks' => [
                'finish' => route('buyer.pesanan.show', $order->id),
            ],
        ];

        try {
            $snapResponse = Snap::createTransaction($params);

            if (
                empty($snapResponse->token) ||
                empty($snapResponse->redirect_url)
            ) {
                throw new \RuntimeException(
                    'Midtrans tidak memberikan token atau URL pembayaran.'
                );
            }

            DB::transaction(function () use (
                $order,
                $buyer,
                $snapResponse,
                $midtransOrderId,
                $expiresAt
            ) {
                $lockedOrder = Order::whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $lockedOrder->buyer_id === $buyer->id &&
                    $lockedOrder->status === 'dikonfirmasi' &&
                    $lockedOrder->status_bayar !== 'sah',
                    409,
                    'Pesanan tidak dapat dibayar.'
                );

                $payment = Payment::where('order_id', $lockedOrder->id)
                    ->lockForUpdate()
                    ->first();

                abort_if(
                    $payment &&
                    ! $payment->isMidtrans() &&
                    in_array(
                        $payment->status,
                        [Payment::MENUNGGU, Payment::DISETUJUI],
                        true
                    ),
                    409,
                    'Pembayaran manual sebelumnya masih tercatat.'
                );

                $paymentData = [
                    'user_id' => $buyer->id,
                    'order_id' => $lockedOrder->id,
                    'order_number' => $lockedOrder->nomor_order,
                    'buyer_name' => $buyer->name,
                    'store_name' => $lockedOrder->store?->name ?? 'Peternak',
                    'item_summary' => $lockedOrder->nama_item,

                    'amount' => $lockedOrder->total_harga,
                    'amount_billed' => $lockedOrder->total_harga,

                    'bank_name' => $lockedOrder->metode_bayar === 'qris'
                        ? 'Midtrans QRIS'
                        : 'Midtrans Bank Transfer',

                    'destination_account' => '-',
                    'destination_name' => 'Midtrans',

                    'sender_name' => null,
                    'transferred_at' => null,
                    'proof_path' => null,
                    'proof_original_name' => null,

                    'status' => Payment::MENUNGGU,
                    'payment_gateway' => Payment::GATEWAY_MIDTRANS,

                    'midtrans_order_id' => $midtransOrderId,
                    'midtrans_transaction_id' => null,
                    'snap_token' => $snapResponse->token,
                    'snap_redirect_url' => $snapResponse->redirect_url,

                    'gateway_status' => 'pending',
                    'payment_type' => null,
                    'payment_bank' => null,
                    'va_number' => null,

                    'paid_at' => null,
                    'expires_at' => $expiresAt,
                    'due_at' => $expiresAt,

                    'decision_note' => null,
                    'decided_by' => null,
                    'decided_at' => null,
                ];

                if ($payment) {
                    $payment->update($paymentData);
                } else {
                    Payment::create($paymentData);
                }

                $lockedOrder->update([
                    'status_bayar' => 'menunggu_verifikasi',
                ]);
            });

            return redirect()->away($snapResponse->redirect_url);

        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'payment' => 'Transaksi Midtrans gagal dibuat. Silakan coba kembali.',
            ]);
        }
    }

    /**
     * Webhook notifikasi pembayaran Midtrans.
     */
    public function webhook(): JsonResponse
    {
        if (! config('services.midtrans.server_key')) {
            return response()->json([
                'message' => 'Konfigurasi Midtrans belum tersedia.',
            ], 500);
        }

        try {
            $this->configureMidtrans();

            // SDK mengambil status transaksi langsung dari API Midtrans.
            $notification = new Notification();

            $midtransOrderId = (string) ($notification->order_id ?? '');

            if ($midtransOrderId === '') {
                return response()->json([
                    'message' => 'ID transaksi tidak ditemukan.',
                ], 422);
            }

            $payment = Payment::where(
                'midtrans_order_id',
                $midtransOrderId
            )->first();

            if (! $payment) {
                return response()->json([
                    'message' => 'Transaksi tidak ditemukan.',
                ], 404);
            }

            // Validasi nominal transaksi.
           if (! is_numeric($notification->gross_amount)) {
                return response()->json([
                    'message' => 'Nominal transaksi tidak valid.',
                ], 422);
            }

            $grossAmount = (int) round(
                (float) $notification->gross_amount
            );

            $expectedAmount = (int) round(
                (float) $payment->amount_billed
            );

            if ($grossAmount !== $expectedAmount) {
                return response()->json([
                    'message' => 'Nominal transaksi tidak sesuai.',
                ], 422);
            }

            $transactionStatus = (string) ($notification->transaction_status ?? '');
            $fraudStatus = (string) ($notification->fraud_status ?? '');
            $statusCode = (string) ($notification->status_code ?? '');

            $transactionId = $notification->transaction_id ?? null;
            $paymentType = $notification->payment_type ?? null;

            /*
             * Data VA dapat berupa array atau objek.
             * data_get() dapat membaca keduanya.
             */
            $vaNumbers = $notification->va_numbers ?? [];

            $paymentBank = data_get($vaNumbers, '0.bank');
            $vaNumber = data_get($vaNumbers, '0.va_number');

            // Alternatif data VA untuk channel Permata.
            if (! $vaNumber) {
                $vaNumber = $notification->permata_va_number ?? null;
            }

            // Jika bank tidak tersedia pada data VA, gunakan acquirer.
            if (! $paymentBank) {
                $paymentBank = $notification->acquirer ?? null;
            }

            DB::transaction(function () use (
                $payment,
                $transactionStatus,
                $fraudStatus,
                $statusCode,
                $transactionId,
                $paymentType,
                $paymentBank,
                $vaNumber
            ) {
                $lockedPayment = Payment::whereKey($payment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $order = Order::whereKey($lockedPayment->order_id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedPayment->isMidtrans()) {
                    return;
                }

                // Pembayaran yang sudah lunas tidak boleh diturunkan statusnya.
                if ($lockedPayment->status === Payment::DISETUJUI) {
                    return;
                }

                $paymentData = [
                    'midtrans_transaction_id' => $transactionId,
                    'gateway_status' => $transactionStatus,
                    'payment_type' => $paymentType,
                    'payment_bank' => $paymentBank,
                    'va_number' => $vaNumber,
                ];

                $isSuccessful = (
                    $statusCode === '200' &&
                    (
                        $transactionStatus === 'settlement' ||
                        (
                            $transactionStatus === 'capture' &&
                            $fraudStatus === 'accept'
                        )
                    )
                );

                if ($isSuccessful) {
                    $paymentData['status'] = Payment::DISETUJUI;
                    $paymentData['paid_at'] = now();
                    $paymentData['decision_note'] = null;

                    $lockedPayment->update($paymentData);

                    if ($order) {
                        $order->update([
                            'status_bayar' => 'sah',
                        ]);
                    }

                    return;
                }

                if ($transactionStatus === 'pending') {
                    $paymentData['status'] = Payment::MENUNGGU;

                    $lockedPayment->update($paymentData);

                    if ($order) {
                        $order->update([
                            'status_bayar' => 'menunggu_verifikasi',
                        ]);
                    }

                    return;
                }

                if (in_array(
                    $transactionStatus,
                    ['deny', 'expire', 'cancel', 'failure'],
                    true
                )) {
                    $paymentData['status'] = Payment::BELUM_DIBAYAR;
                    $paymentData['paid_at'] = null;

                    $lockedPayment->update($paymentData);

                    if ($order) {
                        $order->update([
                            'status_bayar' => 'belum',
                        ]);
                    }

                    return;
                }

                // Status lain tetap dicatat tanpa mengubah status pembayaran.
                $lockedPayment->update($paymentData);
            });

            return response()->json([
                'message' => 'Notifikasi berhasil diproses.',
            ]);

        } catch (Throwable $e) {
            report($e);

            // HTTP 500 agar Midtrans dapat mencoba mengirim notifikasi ulang.
            return response()->json([
                'message' => 'Gagal memproses notifikasi pembayaran.',
            ], 500);
        }
    }

    /**
     * Fitur unggah bukti manual untuk pembayaran lama.
     */
    public function unggahBukti(
        Request $request,
        Order $order
    ): RedirectResponse {
        abort_unless(
            $order->buyer_id === Auth::id(),
            403
        );

        $data = $request->validate([
            'sender_name' => ['required', 'string', 'max:255'],
            'proof' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'sender_name.required' => 'Nama pengirim wajib diisi.',
            'proof.required' => 'Bukti pembayaran wajib diunggah.',
            'proof.image' => 'File harus berupa gambar.',
            'proof.mimes' => 'Format bukti harus JPG, JPEG, PNG, atau WEBP.',
            'proof.max' => 'Ukuran bukti maksimal 5 MB.',
        ]);

        abort_unless(
            $order->status === 'dikonfirmasi',
            403,
            'Pesanan belum dikonfirmasi peternak.'
        );

        $payment = Payment::where('order_id', $order->id)->first();

        if ($payment && $payment->isMidtrans()) {
            return back()->withErrors([
                'payment' => 'Pesanan ini menggunakan pembayaran Midtrans.',
            ]);
        }

        if ($payment && $payment->status === Payment::DISETUJUI) {
            return back()->withErrors([
                'payment' => 'Pembayaran sudah disetujui.',
            ]);
        }

        if ($payment && $payment->status === Payment::MENUNGGU) {
            return back()->withErrors([
                'payment' => 'Bukti pembayaran sudah dikirim dan sedang diperiksa.',
            ]);
        }

        $proofPath = $request->file('proof')->store(
            'payments',
            'local'
        );

        try {
            DB::transaction(function () use (
                $order,
                $data,
                $proofPath,
                &$payment
            ) {
                $lockedOrder = Order::whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $lockedOrder->buyer_id === Auth::id() &&
                    $lockedOrder->status === 'dikonfirmasi',
                    403,
                    'Pesanan tidak dapat dibayar.'
                );

                $payment = Payment::where('order_id', $lockedOrder->id)
                    ->lockForUpdate()
                    ->first();

                abort_if(
                    $payment && $payment->isMidtrans(),
                    409,
                    'Pesanan ini menggunakan pembayaran Midtrans.'
                );

                abort_if(
                    $payment && in_array(
                        $payment->status,
                        [Payment::MENUNGGU, Payment::DISETUJUI],
                        true
                    ),
                    409,
                    'Pembayaran sudah dikirim atau sudah lunas.'
                );

                $isQris = $lockedOrder->metode_bayar === 'qris';

                $paymentData = [
                    'user_id' => Auth::id(),
                    'order_id' => $lockedOrder->id,
                    'order_number' => $lockedOrder->nomor_order,
                    'buyer_name' => Auth::user()->name,
                    'store_name' => $lockedOrder->store?->name ?? 'Peternak',
                    'item_summary' => $lockedOrder->nama_item,

                    'amount' => $lockedOrder->total_harga,
                    'amount_billed' => $lockedOrder->total_harga,

                    'bank_name' => $isQris
                        ? 'QRIS DEMO'
                        : Payment::PLATFORM_BANK,

                    'destination_account' => $isQris
                        ? '-'
                        : Payment::PLATFORM_ACCOUNT,

                    'destination_name' => Payment::PLATFORM_NAME,

                    'sender_name' => $data['sender_name'],
                    'transferred_at' => now(),
                    'proof_path' => $proofPath,
                    'proof_original_name' => $data['proof']->getClientOriginalName(),

                    'status' => Payment::MENUNGGU,
                    'payment_gateway' => Payment::GATEWAY_MANUAL,

                    'decision_note' => null,
                    'due_at' => now()->addDay(),
                    'decided_by' => null,
                    'decided_at' => null,
                ];

                if ($payment) {
                    $payment->update($paymentData);
                } else {
                    Payment::create($paymentData);
                }

                $lockedOrder->update([
                    'status_bayar' => 'menunggu_verifikasi',
                ]);
            });

        } catch (Throwable $e) {
            Storage::disk('local')->delete($proofPath);
            throw $e;
        }

        return redirect()
            ->route('buyer.pesanan.show', $order->id)
            ->with(
                'success',
                'Bukti pembayaran berhasil diunggah. Silakan tunggu verifikasi admin.'
            );
    }
}
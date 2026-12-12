@extends('layouts.seller')

@section('title', 'Detail Pesanan')

@section('content')
@php
    $statusClasses = [
        'menunggu_konfirmasi' => 'bg-amber-100 text-amber-800',
        'dikonfirmasi' => 'bg-sky-100 text-sky-800',
        'diproses' => 'bg-blue-100 text-blue-800',
        'dikirim' => 'bg-indigo-100 text-indigo-800',
        'selesai' => 'bg-emerald-100 text-emerald-800',
        'ditolak' => 'bg-red-100 text-red-800',
        'dibatalkan' => 'bg-gray-100 text-gray-700',
    ];

    $paymentLabels = [
        'belum' => 'Belum',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'sah' => 'Sah',
    ];

    $paymentClasses = [
        'belum' => 'bg-gray-100 text-gray-700',
        'menunggu_verifikasi' => 'bg-amber-100 text-amber-800',
        'sah' => 'bg-emerald-100 text-emerald-800',
    ];
@endphp

<div class="mx-auto max-w-5xl space-y-5">

    <a href="{{ route('seller.pesanan.index', request()->query()) }}"
       class="inline-flex text-sm font-medium text-gray-500 hover:text-gray-900">
        ← Kembali ke Pesanan Masuk
    </a>

    <header>
        <p class="mb-2 text-xs text-gray-500">Detail pesanan</p>
        <h1 class="text-2xl font-bold text-gray-900">{{ $order->nomor_order }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            Dibuat {{ $order->created_at?->format('d M Y, H:i') }}
        </p>
    </header>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @error('status')
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $message }}
        </div>
    @enderror

    @error('alasan_pembatalan')
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $message }}
        </div>
    @enderror

    {{-- STATUS PESANAN DAN PEMBAYARAN --}}
    <section class="grid gap-4 sm:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                Status Pesanan
            </p>

            <span class="mt-3 inline-flex rounded-full px-3 py-1.5 text-xs font-semibold {{ $statusClasses[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $statusLabels[$order->status] ?? ucfirst($order->status) }}
            </span>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                Status Bayar
            </p>

            <span class="mt-3 inline-flex rounded-full px-3 py-1.5 text-xs font-semibold {{ $paymentClasses[$order->status_bayar] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $paymentLabels[$order->status_bayar] ?? ucfirst($order->status_bayar ?? '-') }}
            </span>

            <p class="mt-2 text-xs text-gray-500">
                Metode: {{ str_replace('_', ' ', $order->metode_bayar) }}
            </p>
        </div>

    </section>

    {{-- ALASAN PENOLAKAN --}}
    @if ($order->status === 'ditolak' && $order->alasan_penolakan)
        <section class="rounded-xl border border-red-200 bg-red-50 p-5">
            <h2 class="font-semibold text-red-900">Alasan penolakan</h2>
            <p class="mt-2 whitespace-pre-line text-sm text-red-800">
                {{ $order->alasan_penolakan }}
            </p>
        </section>
    @endif

    {{-- INFORMASI BARANG DAN PEMBELI --}}
    <section class="grid gap-5 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-5">
            <h2 class="text-base font-bold text-gray-900">Informasi barang</h2>

            @if ($order->items->isNotEmpty())
                <x-rincian-pesanan :order="$order" />
            @else
                <dl class="mt-4 space-y-3 text-sm">

                    <div>
                        <dt class="text-xs text-gray-500">Item</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $order->nama_item }}</dd>
                    </div>

                    @if ($order->livestockProduct?->commodityType)
                        <div>
                            <dt class="text-xs text-gray-500">Jenis produk</dt>
                            <dd class="mt-1 text-gray-800">
                                {{ $order->livestockProduct->commodityType->name }}
                            </dd>
                        </div>
                    @elseif ($order->livestock)
                        <div>
                            <dt class="text-xs text-gray-500">Data ternak</dt>
                            <dd class="mt-1 text-gray-800">
                                {{ $order->livestock->nama_kode ?: $order->livestock->commodityType?->name }}
                            </dd>
                        </div>
                    @endif

                    <div>
                        <dt class="text-xs text-gray-500">Jumlah</dt>
                        <dd class="mt-1 text-gray-800">
                            {{ number_format((float) $order->jumlah, 2, ',', '.') }} {{ $order->satuan }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500">Harga satuan</dt>
                        <dd class="mt-1 text-gray-800">
                            Rp{{ number_format((float) $order->harga_satuan, 0, ',', '.') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500">Total</dt>
                        <dd class="mt-1 text-lg font-bold text-gray-900">
                            Rp{{ number_format((float) $order->total_harga, 0, ',', '.') }}
                        </dd>
                    </div>

                </dl>
            @endif
        </div>

        <div class="space-y-5">

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="text-base font-bold text-gray-900">Data pembeli</h2>

                <p class="mt-4 text-sm font-medium text-gray-900">
                    {{ $order->buyer?->name ?? 'Pembeli' }}
                </p>

                <p class="mt-1 text-sm text-gray-600">{{ $order->buyer?->email }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ $order->no_hp_penerima }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="text-base font-bold text-gray-900">Alamat penerima</h2>

                <p class="mt-4 text-sm font-medium text-gray-900">
                    {{ $order->nama_penerima }}
                </p>

                <p class="mt-1 text-sm text-gray-600">{{ $order->alamat_penerima }}</p>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $order->kota_kabupaten_penerima }}, {{ $order->provinsi_penerima }}
                </p>
                <p class="mt-1 text-sm text-gray-600">{{ $order->no_hp_penerima }}</p>
            </div>

        </div>
    </section>

    {{-- KONFIRMASI ATAU TOLAK PESANAN --}}
    @if ($order->status === 'menunggu_konfirmasi')
        <section class="rounded-xl border border-gray-200 bg-white p-5">

            <h2 class="text-base font-bold text-gray-900">Tindakan pesanan</h2>

            <p class="mt-1 text-sm text-gray-500">
                Konfirmasi atau tolak pesanan ini. Keputusan hanya dapat dilakukan sekali.
            </p>

            <div class="mt-4 flex flex-wrap items-start gap-3">

                <form method="POST" action="{{ route('seller.pesanan.confirm', $order->id) }}">
                    @csrf

                    <button type="submit"
                            class="rounded-lg bg-[#2d5a27] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#234a1f]">
                        Konfirmasi Pesanan
                    </button>
                </form>

                <form method="POST"
                      action="{{ route('seller.pesanan.reject', $order->id) }}"
                      class="w-full max-w-xl space-y-2">

                    @csrf

                    <label for="alasan_penolakan" class="block text-sm font-medium text-gray-700">
                        Alasan penolakan <span class="text-red-600">*</span>
                    </label>

                    <textarea id="alasan_penolakan"
                              name="alasan_penolakan"
                              rows="3"
                              maxlength="1000"
                              required
                              class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">{{ old('alasan_penolakan') }}</textarea>

                    @error('alasan_penolakan')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                            class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">
                        Tolak Pesanan
                    </button>

                </form>
            </div>
        </section>
    @endif

    {{-- KONFIRMASI PEMBAYARAN COD --}}
    @if ($order->status === 'dikonfirmasi' && $order->status_bayar === 'belum' && $order->metode_bayar === 'cod')

        <section class="rounded-xl border border-gray-200 bg-white p-5">

            <h2 class="text-base font-bold text-gray-900">
                Konfirmasi pembayaran COD
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Konfirmasikan setelah pembayaran diterima dari pembeli.
            </p>

            <button type="button"
                    data-open-cod-confirm="cod-payment-dialog"
                    class="mt-4 rounded-lg bg-[#2d5a27] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#234a1f]">
                Tandai Sudah Dibayar (COD)
            </button>

        </section>

        <dialog id="cod-payment-dialog"
                class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-2xl p-0 shadow-xl backdrop:bg-black/40">

            <form method="POST"
                  action="{{ route('seller.pesanan.konfirmasi-cod', $order->id) }}"
                  class="p-5">

                @csrf

                <h2 class="text-base font-bold text-gray-900">
                    Konfirmasi pembayaran COD?
                </h2>

                <p class="mt-2 text-sm text-gray-600">
                    Status pembayaran pesanan #{{ $order->nomor_order }} akan ditandai sah.
                </p>

                <div class="mt-5 flex justify-end gap-2">

                    <button type="button"
                            data-close-cod-confirm="cod-payment-dialog"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>

                    <button type="submit"
                            class="rounded-lg bg-[#2d5a27] px-4 py-2 text-sm font-semibold text-white hover:bg-[#234a1f]">
                        Konfirmasi pembayaran
                    </button>

                </div>
            </form>
        </dialog>
    @endif

    {{-- STATUS DIKONFIRMASI: SIAPKAN PENGIRIMAN --}}
    @if ($order->status === 'dikonfirmasi' && $order->status_bayar === 'sah')

        <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">

            <h2 class="text-base font-bold text-emerald-900">
                Pesanan siap disiapkan
            </h2>

            <p class="mt-2 text-sm text-emerald-800">
                Pembayaran sudah sah. Silakan siapkan barang pesanan sebelum melakukan pengantaran kepada pembeli.
            </p>

            <button type="button"
                    data-open-shipment-confirm="shipment-preparation-dialog"
                    class="mt-4 rounded-lg bg-[#2d5a27] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#234a1f]">
                Siapkan pengiriman
            </button>

        </section>

        <dialog id="shipment-preparation-dialog"
                class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-2xl p-0 shadow-xl backdrop:bg-black/40">

            <form method="POST"
                  action="{{ route('seller.pesanan.siapkan-pengiriman', $order->id) }}"
                  class="p-5">

                @csrf

                <h2 class="text-base font-bold text-gray-900">
                    Siapkan pesanan untuk dikirim?
                </h2>

                <p class="mt-2 text-sm text-gray-600">
                    Status pesanan #{{ $order->nomor_order }} akan berubah menjadi Diproses.
                </p>

                <div class="mt-5 flex justify-end gap-2">

                    <button type="button"
                            data-close-shipment-confirm="shipment-preparation-dialog"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>

                    <button type="submit"
                            class="rounded-lg bg-[#2d5a27] px-4 py-2 text-sm font-semibold text-white hover:bg-[#234a1f]">
                        Ya, Siapkan Pengiriman
                    </button>

                </div>
            </form>
        </dialog>
    @endif

    {{-- STATUS DIPROSES: TANDAI SUDAH DIKIRIM --}}
    @if ($order->status === 'diproses' && $order->status_bayar === 'sah')

        <section class="rounded-xl border border-blue-200 bg-blue-50 p-5">

            <h2 class="text-base font-bold text-blue-900">
                Pesanan sedang diproses
            </h2>

            <p class="mt-2 text-sm text-blue-800">
                Jika barang sudah benar-benar diantar atau diserahkan kepada pembeli, tekan tombol di bawah untuk memperbarui status pesanan menjadi Dikirim.
            </p>

            <button type="button"
                    data-open-shipped-confirm="shipped-confirm-dialog"
                    class="mt-4 rounded-lg bg-[#2d5a27] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#234a1f]">
                Tandai Sudah Dikirim
            </button>

        </section>

        <dialog id="shipped-confirm-dialog"
                class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-2xl p-0 shadow-xl backdrop:bg-black/40">

            <form method="POST"
                  action="{{ route('seller.pesanan.tandai-dikirim', $order->id) }}"
                  class="p-5">

                @csrf

                <h2 class="text-base font-bold text-gray-900">
                    Tandai pesanan sudah dikirim?
                </h2>

                <p class="mt-2 text-sm text-gray-600">
                    Pastikan pesanan sudah benar-benar diantar atau diserahkan kepada pembeli. Status pesanan akan berubah menjadi Dikirim.
                </p>

                <div class="mt-5 flex justify-end gap-2">

                    <button type="button"
                            data-close-shipped-confirm="shipped-confirm-dialog"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Belum
                    </button>

                    <button type="submit"
                            class="rounded-lg bg-[#2d5a27] px-4 py-2 text-sm font-semibold text-white hover:bg-[#234a1f]">
                        Ya, Sudah Dikirim
                    </button>

                </div>
            </form>
        </dialog>
    @endif

    {{-- INFORMASI MENUNGGU PEMBELI --}}
    @if ($order->status === 'dikirim')

        <section class="rounded-xl border border-indigo-200 bg-indigo-50 p-5">

            <h2 class="text-base font-bold text-indigo-900">
                Pesanan sudah dikirim
            </h2>

            <p class="mt-2 text-sm text-indigo-800">
                Pesanan telah ditandai dikirim. Sekarang menunggu pembeli mengonfirmasi bahwa barang sudah diterima.
            </p>

        </section>
    @endif

    @if ($order->status === 'selesai')

        <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-5">

            <h2 class="text-base font-bold text-emerald-900">
                Pesanan selesai
            </h2>

            <p class="mt-2 text-sm text-emerald-800">
                Pembeli telah mengonfirmasi penerimaan pesanan.
            </p>

        </section>
    @endif

    {{-- PEMBATALAN PESANAN --}}
    @if (
        in_array($order->status, ['dikonfirmasi', 'diproses'], true)
        && ! (
            $order->metode_bayar !== 'cod'
            && in_array($order->status_bayar, ['menunggu_verifikasi', 'sah'], true)
        )
    )

        <section class="rounded-xl border border-red-200 bg-white p-5">

            <h2 class="text-base font-bold text-gray-900">
                Batalkan Pesanan
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Stok barang akan dikembalikan. Pembatalan hanya dapat dilakukan sekali.
            </p>

            <form method="POST"
                  action="{{ route('seller.pesanan.cancel', $order->id) }}"
                  class="mt-4 w-full max-w-xl space-y-2">

                @csrf

                <label for="alasan_pembatalan" class="block text-sm font-medium text-gray-700">
                    Alasan pembatalan <span class="text-red-600">*</span>
                </label>

                <textarea id="alasan_pembatalan"
                          name="alasan_pembatalan"
                          rows="3"
                          maxlength="1000"
                          required
                          class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-100">{{ old('alasan_pembatalan') }}</textarea>

                @error('alasan_pembatalan')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror

                <button type="submit"
                        class="rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">
                    Batalkan Pesanan
                </button>

            </form>
        </section>
    @endif

    {{-- RIWAYAT STATUS --}}
    <section class="rounded-xl border border-gray-200 bg-white p-5">

        <h2 class="text-base font-bold text-gray-900">
            Riwayat status
        </h2>

        @forelse ($order->statusHistories as $history)

            <article class="mt-4 flex gap-3 border-l-2 border-[#dce8d7] pl-4">

                <div class="min-w-0 flex-1">

                    <div class="flex flex-wrap items-center gap-2">

                        <span class="font-semibold text-gray-900">
                            {{ $statusLabels[$history->status] ?? ucfirst($history->status) }}
                        </span>

                        <span class="text-xs text-gray-500">
                            {{ $history->created_at?->format('d M Y, H:i') }}
                        </span>

                    </div>

                    @if ($history->keterangan)
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-600">
                            {{ $history->keterangan }}
                        </p>
                    @endif

                    <p class="mt-1 text-xs text-gray-500">
                        {{ $history->actor?->name ?? 'Sistem' }}
                    </p>

                </div>

            </article>

        @empty

            <p class="mt-3 text-sm text-gray-500">
                Belum ada riwayat status.
            </p>

        @endforelse

    </section>

</div>

<script>
    (() => {
        document.querySelectorAll('[data-open-cod-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.openCodConfirm)?.showModal();
            });
        });

        document.querySelectorAll('[data-close-cod-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.closeCodConfirm)?.close();
            });
        });

        document.querySelectorAll('[data-open-shipment-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.openShipmentConfirm)?.showModal();
            });
        });

        document.querySelectorAll('[data-close-shipment-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.closeShipmentConfirm)?.close();
            });
        });

        document.querySelectorAll('[data-open-shipped-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.openShippedConfirm)?.showModal();
            });
        });

        document.querySelectorAll('[data-close-shipped-confirm]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById(button.dataset.closeShippedConfirm)?.close();
            });
        });
    })();
</script>
@endsection
@extends('layouts.buyer')

@section('title', 'Detail Pesanan')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">

    {{-- Notifikasi --}}
    @if (session('success'))
        <div role="status" class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <a href="{{ route('buyer.pesanan.index') }}"
       class="mb-6 inline-flex text-sm font-medium text-slate-500 hover:text-slate-800">
        ← Kembali ke Pesanan Saya
    </a>

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Detail Pesanan</h1>
        <p class="mt-2 text-sm text-slate-500">
            Nomor pesanan: {{ $pesanan->nomor_order }}
        </p>
    </div>

    {{-- Status Pesanan --}}
    @php
        $statusLabel = [
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'dikonfirmasi' => 'Pesanan Dikonfirmasi',
            'menunggu_verifikasi_bayar' => 'Menunggu Verifikasi Pembayaran',
            'lunas' => 'Pembayaran Lunas',
            'diproses' => 'Sedang Diproses',
            'dikirim' => 'Sedang Dikirim',
            'selesai' => 'Pesanan Selesai',
            'ditolak' => 'Pesanan Ditolak',
            'dibatalkan' => 'Pesanan Dibatalkan',
        ];

        $statusSaatIni = $statusLabel[$pesanan->status]
            ?? ucfirst(str_replace('_', ' ', $pesanan->status));

        $pembayaran = $pesanan->payment;
        $pembayaranMidtrans = $pembayaran && $pembayaran->isMidtrans();
    @endphp

    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-sm text-slate-500">Status saat ini</p>
        <h2 class="mt-2 text-xl font-bold text-slate-800">
            {{ $statusSaatIni }}
        </h2>
    </div>

    {{-- Alasan Penolakan --}}
    @if ($pesanan->status === 'ditolak')
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-6">
            <h2 class="font-bold text-red-800">Pesanan Ditolak</h2>

            <p class="mt-2 text-sm text-red-700">
                Mohon maaf, pesanan kamu tidak dapat diproses oleh peternak.
            </p>

            @if ($pesanan->alasan_penolakan)
                <div class="mt-4 rounded-xl bg-white p-4">
                    <p class="text-sm font-semibold text-slate-700">
                        Alasan penolakan:
                    </p>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ $pesanan->alasan_penolakan }}
                    </p>
                </div>
            @else
                <p class="mt-3 text-sm text-red-600">
                    Peternak belum memberikan alasan penolakan.
                </p>
            @endif
        </div>
    @endif

    {{-- Pembayaran QRIS dan Transfer Bank melalui Midtrans --}}
    @if (
        $pesanan->status === 'dikonfirmasi' &&
        in_array($pesanan->metode_bayar, ['qris', 'transfer_bank'], true)
    )
        <section class="mb-6 rounded-2xl border border-green-200 bg-white p-6 shadow-sm">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-800">
                    {{ $pesanan->metode_bayar === 'qris'
                        ? 'Pembayaran QRIS'
                        : 'Pembayaran Transfer Bank' }}
                </h2>

                <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">
                    MIDTRANS SANDBOX
                </span>
            </div>

            <p class="mt-2 text-sm text-slate-500">
                Pesanan telah dikonfirmasi peternak. Silakan lanjutkan pembayaran
                melalui halaman pembayaran aman Midtrans.
            </p>

            {{-- Total Pembayaran --}}
            <div class="mt-5 rounded-xl bg-slate-50 p-5">
                <p class="text-sm text-slate-500">Total pembayaran</p>
                <p class="mt-1 text-2xl font-bold text-slate-800">
                    Rp{{ number_format((float) $pesanan->total_harga, 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs text-slate-500">
                    Sudah termasuk harga barang, ongkos kirim, dan biaya layanan.
                </p>
            </div>

            {{-- Pembayaran Sudah Lunas --}}
            @if ($pembayaran && $pembayaran->status === \App\Models\Payment::DISETUJUI)
                <div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4">
                    <p class="font-semibold text-green-800">
                        Pembayaran Berhasil - Lunas
                    </p>

                    <p class="mt-1 text-sm text-green-700">
                        Pembayaran telah dikonfirmasi otomatis oleh Midtrans.
                    </p>

                    @if ($pembayaran->paid_at)
                        <p class="mt-2 text-xs text-green-700">
                            Waktu pembayaran:
                            {{ $pembayaran->paid_at->format('d M Y, H:i') }}
                        </p>
                    @endif
                </div>

            {{-- Transaksi Midtrans Sedang Menunggu --}}
            @elseif (
                $pembayaranMidtrans &&
                $pembayaran->status === \App\Models\Payment::MENUNGGU
            )
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="font-semibold text-amber-800">
                        Menunggu Pembayaran
                    </p>

                    <p class="mt-1 text-sm text-amber-700">
                        Silakan selesaikan pembayaran melalui halaman Midtrans.
                        Status akan diperbarui otomatis setelah pembayaran berhasil.
                    </p>

                    @if ($pembayaran->expires_at)
                        <p class="mt-2 text-xs text-amber-700">
                            Batas pembayaran:
                            {{ $pembayaran->expires_at->format('d M Y, H:i') }}
                        </p>
                    @endif
                </div>

                <form
                    action="{{ route('buyer.pembayaran.bayar', $pesanan->id) }}"
                    method="POST"
                    class="mt-5"
                >
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-800"
                    >
                        Lanjutkan Pembayaran
                    </button>
                </form>

            {{-- Transaksi Midtrans Kedaluwarsa atau Gagal --}}
            @elseif (
                $pembayaranMidtrans &&
                $pembayaran->status === \App\Models\Payment::BELUM_DIBAYAR
            )
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4">
                    <p class="font-semibold text-red-800">
                        Pembayaran Belum Berhasil
                    </p>

                    <p class="mt-1 text-sm text-red-700">
                        @if ($pembayaran->gateway_status === 'expire')
                            Waktu pembayaran telah berakhir.
                        @elseif ($pembayaran->gateway_status === 'cancel')
                            Transaksi pembayaran dibatalkan.
                        @elseif ($pembayaran->gateway_status === 'deny')
                            Pembayaran ditolak oleh penyedia pembayaran.
                        @else
                            Transaksi sebelumnya tidak berhasil. Silakan coba kembali.
                        @endif
                    </p>
                </div>

                <form
                    action="{{ route('buyer.pembayaran.bayar', $pesanan->id) }}"
                    method="POST"
                    class="mt-5"
                >
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-800"
                    >
                        Bayar Ulang
                    </button>
                </form>

            {{-- Pembayaran Manual Lama --}}
            @elseif ($pembayaran && ! $pembayaranMidtrans)
                @if ($pembayaran->status === \App\Models\Payment::MENUNGGU)
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="font-semibold text-amber-800">
                            Menunggu Verifikasi Admin
                        </p>
                        <p class="mt-1 text-sm text-amber-700">
                            Bukti pembayaran sudah dikirim. Silakan tunggu admin memeriksa pembayaran.
                        </p>
                        <p class="mt-2 text-xs text-amber-700">
                            Nama pengirim: {{ $pembayaran->sender_name }}
                        </p>
                    </div>

                @elseif ($pembayaran->status === \App\Models\Payment::DISETUJUI)
                    <div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4">
                        <p class="font-semibold text-green-800">
                            Pembayaran Berhasil - Lunas
                        </p>
                        <p class="mt-1 text-sm text-green-700">
                            Pembayaran manual telah disetujui oleh admin.
                        </p>
                    </div>

                @else
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4">
                        <p class="font-semibold text-red-800">
                            Pembayaran Manual Belum Berhasil
                        </p>
                        <p class="mt-1 text-sm text-red-700">
                            {{ $pembayaran->decision_note ?: 'Silakan hubungi admin untuk informasi lebih lanjut.' }}
                        </p>
                    </div>
                @endif

            {{-- Belum Ada Transaksi --}}
            @else
                <form
                    action="{{ route('buyer.pembayaran.bayar', $pesanan->id) }}"
                    method="POST"
                    class="mt-5"
                >
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-green-800"
                    >
                        Bayar Sekarang
                    </button>
                </form>
            @endif

            <p class="mt-4 text-center text-xs text-slate-400">
                Pembayaran diproses melalui Midtrans Sandbox untuk keperluan pengujian.
            </p>
        </section>
    @endif

    {{-- Chat dengan Penjual --}}
    @if ($pesanan->store && Route::has('buyer.chat.open'))
        <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 p-6">
            <div class="flex items-start gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700">
                    <svg
                        viewBox="0 0 24 24"
                        class="h-6 w-6"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 8.4 8.4 0 0 1-4-.9L3 21l1.9-5.5a8.4 8.4 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3h.5a8.5 8.5 0 0 1 8 8v.5Z"/>
                        <path d="M8 10h8M8 14h5"/>
                    </svg>
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="font-bold text-green-900">
                        Butuh informasi lebih lanjut?
                    </h2>

                    <p class="mt-2 text-sm text-green-800">
                        Hubungi penjual untuk bertanya mengenai pesanan
                        {{ $pesanan->nama_item }}.
                    </p>

                    <a
                        href="{{ route('buyer.chat.open', $pesanan->store_id) }}"
                        class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white hover:bg-green-800"
                    >
                        Chat dengan Penjual
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Informasi Barang --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-bold text-slate-800">
            Informasi Pesanan
        </h2>

        @if ($pesanan->items->isNotEmpty())
            @if ($pesanan->store)
                <p class="text-sm text-slate-500">
                    Toko:
                    <span class="font-semibold text-slate-800">
                        {{ $pesanan->store->name }}
                    </span>
                </p>
            @endif

            <x-rincian-pesanan :order="$pesanan" />
        @else
            <p class="font-semibold text-slate-800">
                {{ $pesanan->nama_item }}
            </p>

            <div class="mt-4 space-y-2 text-sm text-slate-600">
                <div class="flex justify-between gap-4">
                    <span>Jumlah</span>
                    <span>
                        {{ number_format((float) $pesanan->jumlah, 2, ',', '.') }}
                        {{ $pesanan->satuan ?? 'ekor' }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span>Harga satuan</span>
                    <span>
                        Rp{{ number_format((float) $pesanan->harga_satuan, 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex justify-between gap-4 border-t pt-3 font-bold text-slate-800">
                    <span>Total</span>
                    <span>
                        Rp{{ number_format((float) $pesanan->total_harga, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        @endif
    </div>

    {{-- Informasi Penerima --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-bold text-slate-800">
            Informasi Penerima
        </h2>

        <p class="font-semibold text-slate-800">
            {{ $pesanan->nama_penerima }}
        </p>

        <p class="mt-1 text-sm text-slate-500">
            {{ $pesanan->no_hp_penerima }}
        </p>

        <p class="mt-2 text-sm text-slate-500">
            {{ $pesanan->alamat_penerima }},
            {{ $pesanan->kota_kabupaten_penerima }},
            {{ $pesanan->provinsi_penerima }}
        </p>
    </div>

    {{-- Konfirmasi Pesanan Diterima --}}
    @if ($pesanan->status === 'dikirim')
        <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 p-6">
            <h2 class="font-bold text-green-800">
                Apakah pesanan sudah diterima?
            </h2>

            <p class="mt-2 text-sm text-green-700">
                Konfirmasikan jika ternak sudah sampai dan diterima dengan baik.
            </p>

            <form
                action="{{ route('buyer.pesanan.konfirmasi', $pesanan->id) }}"
                method="POST"
                class="mt-4"
                onsubmit="return confirm('Yakin pesanan sudah diterima?')"
            >
                @csrf

                <button
                    type="submit"
                    class="rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white hover:bg-green-800"
                >
                    Konfirmasi Pesanan Diterima
                </button>
            </form>
        </div>
    @endif

    {{-- Ulasan --}}
    @php
        $ulasan = $pesanan->review;
    @endphp

    @if ($pesanan->status === 'selesai')
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

            @if ((int) auth()->id() === (int) $pesanan->buyer_id && $ulasan)
                <h2 class="font-bold text-slate-800">
                    Ulasan Anda
                </h2>

                <div
                    class="mt-3 flex items-center gap-1 text-amber-500"
                    aria-label="Rating {{ $ulasan->rating }} dari 5"
                >
                    @for ($bintang = 1; $bintang <= 5; $bintang++)
                        <span aria-hidden="true">
                            {{ $bintang <= $ulasan->rating ? '★' : '☆' }}
                        </span>
                    @endfor

                    <span class="ml-2 text-sm font-semibold text-slate-700">
                        {{ $ulasan->rating }}/5
                    </span>
                </div>

                @if ($ulasan->komentar)
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-600">
                        {{ $ulasan->komentar }}
                    </p>
                @endif

                @if ($ulasan->foto_path)
                    <a
                        href="{{ Storage::disk('public')->url($ulasan->foto_path) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 inline-block"
                    >
                        <img
                            src="{{ Storage::disk('public')->url($ulasan->foto_path) }}"
                            alt="Foto ulasan pesanan"
                            class="max-h-64 rounded-xl border border-slate-200 object-cover"
                        >
                    </a>
                @endif

                @if ($ulasan->balasan)
                    <div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4">
                        <p class="font-semibold text-green-900">
                            Balasan dari toko
                        </p>

                        <p class="mt-2 whitespace-pre-line text-sm text-green-800">
                            {{ $ulasan->balasan }}
                        </p>

                        <p class="mt-2 text-xs text-green-700">
                            {{ $ulasan->dibalas_at?->format('d M Y, H:i') }}
                        </p>
                    </div>
                @endif

            @elseif ((int) auth()->id() === (int) $pesanan->buyer_id)
                <h2 class="font-bold text-slate-800">
                    Bagaimana pengalaman Anda?
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Bagikan penilaian untuk pesanan ini kepada pembeli lain.
                </p>

                <form
                    action="{{ route('buyer.ulasan.store', $pesanan->id) }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="mt-5 space-y-4"
                >
                    @csrf

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-slate-700">
                            Rating <span class="text-red-600">*</span>
                        </legend>

                        <div class="flex flex-row-reverse justify-end gap-1">
                            @for ($bintang = 5; $bintang >= 1; $bintang--)
                                <label class="cursor-pointer text-3xl leading-none text-slate-300 has-[:checked]:text-amber-400">
                                    <input
                                        type="radio"
                                        name="rating"
                                        value="{{ $bintang }}"
                                        required
                                        @checked((string) old('rating') === (string) $bintang)
                                        class="peer sr-only"
                                    >

                                    <span
                                        aria-hidden="true"
                                        class="peer-checked:text-amber-400 hover:text-amber-300"
                                    >
                                        ★
                                    </span>

                                    <span class="sr-only">
                                        {{ $bintang }} bintang
                                    </span>
                                </label>
                            @endfor
                        </div>

                        @error('rating')
                            <p class="mt-1 text-sm text-red-700">
                                {{ $message }}
                            </p>
                        @enderror
                    </fieldset>

                    <div>
                        <label
                            for="komentar-ulasan"
                            class="mb-1 block text-sm font-medium text-slate-700"
                        >
                            Komentar (opsional)
                        </label>

                        <textarea
                            id="komentar-ulasan"
                            name="komentar"
                            rows="4"
                            maxlength="1000"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
                        >{{ old('komentar') }}</textarea>

                        @error('komentar')
                            <p class="mt-1 text-sm text-red-700">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label
                            for="foto-ulasan"
                            class="mb-1 block text-sm font-medium text-slate-700"
                        >
                            Foto (opsional)
                        </label>

                        <input
                            id="foto-ulasan"
                            type="file"
                            name="foto"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                        >

                        <p class="mt-1 text-xs text-slate-500">
                            JPG, PNG, atau WEBP; maksimal 5 MB.
                        </p>

                        @error('foto')
                            <p class="mt-1 text-sm text-red-700">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="rounded-xl bg-green-700 px-5 py-3 text-sm font-semibold text-white hover:bg-green-800"
                    >
                        Kirim Ulasan
                    </button>
                </form>
            @endif
        </section>
    @endif

</div>
@endsection
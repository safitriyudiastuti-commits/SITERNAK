@extends('layouts.buyer')

@section('title', 'Pemesanan')

@section('content')
@php
    $ke = fn (string $nama, array $param = []) => Route::has($nama) ? route($nama, $param) : '#';
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => number_format((float) $n, fmod((float) $n, 1) == 0 ? 0 : 2, ',', '.');

    $tunggal = $baris->count() === 1;
    $satu = $baris->first();
    $dariKeranjang = ! empty($keranjangIds);
    $metode = old('metode_bayar', $codBisa ? 'cod' : 'qris');

    $subtotalAwal = $baris->sum(fn ($b) =>
        $b->r->harga * ($bisaUbahJumlah ? old('jumlah', $b->jumlah) : $b->jumlah)
    );

    $lokasiTersedia = $lokasiToko
        && $lokasiToko->latitude !== null
        && $lokasiToko->longitude !== null;

    $label = 'mb-1.5 block text-[0.78125rem] font-semibold leading-4 text-[#1C2118]';
    $isian = 'data-pembeli h-10 w-full rounded-[0.625rem] border border-[#E4E4DC] px-3.5 text-[0.84375rem] font-medium outline-none focus:border-[#2E5B2A] read-only:bg-[#F6F6F2] read-only:text-[#6B7265]';
    $kartu = 'group relative flex h-[5.75rem] cursor-pointer items-start rounded-[0.875rem] border border-[#E4E4DC] bg-white py-[1.125rem] pl-5 pr-[1.125rem] has-[:checked]:border-2 has-[:checked]:border-[#2E5B2A] has-[:checked]:bg-[#E9F1E6]';
    $titik = 'mt-[1.4rem] flex h-[1.125rem] w-[1.125rem] shrink-0 items-center justify-center rounded-full border-[1.25px] border-[#C9CEC3] bg-white after:h-[0.5625rem] after:w-[0.5625rem] after:rounded-full after:bg-[#2E5B2A] after:opacity-0 peer-checked:border-2 peer-checked:border-[#2E5B2A] peer-checked:after:opacity-100';
    $ubin = 'ml-5 flex h-12 w-12 shrink-0 items-center justify-center rounded-[0.875rem] border border-[#E4E4DC] bg-white text-[#2E5B2A]';
@endphp

{{-- Breadcrumb --}}
<nav class="flex items-center text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
    <a href="{{ $ke('buyer.beranda') }}" class="hover:underline">Beranda</a>
    <x-ikon nama="chevronr" class="mx-2 h-3 w-3 text-[#9AA093]" sw="2.2" />

    @if ($dariKeranjang)
        <a href="{{ $ke('buyer.keranjang.index') }}" class="hover:underline">Keranjang Saya</a>
    @else
        <a href="{{ $ke('buyer.katalog.index') }}" class="hover:underline">Katalog Ternak</a>
        <x-ikon nama="chevronr" class="mx-2 h-3 w-3 text-[#9AA093]" sw="2.2" />
        <a href="{{ $ke('buyer.katalog.show', [$satu->r->tipe, $satu->r->id]) }}" class="hover:underline">
            {{ \Illuminate\Support\Str::words($satu->r->nama, 3, '') }}
        </a>
    @endif

    <x-ikon nama="chevronr" class="mx-2 h-3 w-3 text-[#9AA093]" sw="2.2" />
    <span class="font-semibold text-[#1C2118]">Pemesanan</span>
</nav>

<h1 class="mt-3 text-[1.75rem] font-extrabold leading-[2.125rem] text-[#1C2118]">
    Pemesanan
</h1>

@if (session('error') || $errors->any())
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[0.8125rem] text-red-800">
        @if (session('error'))
            <p>{{ session('error') }}</p>
        @endif

        @if ($errors->any())
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

<form id="form-pesan"
      method="POST"
      action="{{ route('buyer.pemesanan.store') }}"
      data-mode="{{ $bisaUbahJumlah ? 'ubah' : 'tetap' }}"
      @if ($bisaUbahJumlah)
          data-harga="{{ $satu->r->harga }}"
          data-stok="{{ $satu->r->stok }}"
          data-satuan="{{ $satu->r->satuan }}"
      @endif
      data-kota-penjual="{{ $toko->kota }}"
      class="mt-6 grid grid-cols-1 items-start gap-8 lg:grid-cols-[46.5rem_minmax(0,1fr)]">

    @csrf

    {{-- Koordinat lokasi pengiriman pembeli --}}
    <input type="hidden"
           name="buyer_latitude"
           id="buyer_latitude"
           value="{{ old('buyer_latitude') }}">

    <input type="hidden"
           name="buyer_longitude"
           id="buyer_longitude"
           value="{{ old('buyer_longitude') }}">

    {{-- Identitas barang --}}
    @if ($tunggal)
        <input type="hidden" name="tipe" value="{{ $satu->r->tipe }}">
        <input type="hidden" name="item" value="{{ $satu->r->id }}">
        <input type="hidden" name="jumlah" value="{{ old('jumlah', $satu->jumlah) }}">
    @else
        @foreach ($baris as $b)
            <input type="hidden"
                   name="barang[]"
                   value="{{ $b->r->tipe }}:{{ $b->r->id }}:{{ $b->jumlah }}">
        @endforeach
    @endif

    @foreach ($keranjangIds as $kid)
        <input type="hidden" name="keranjang[]" value="{{ (int) $kid }}">
    @endforeach

    {{-- ================= KOLOM KIRI ================= --}}
    <div class="space-y-5">

        {{-- Ringkasan pesanan --}}
        <section class="rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5">
            <h2 class="text-[0.9375rem] font-bold leading-[1.125rem] text-[#1C2118]">
                Ringkasan pesanan
            </h2>

            <p class="mt-1 text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
                {{ $toko->penjual }} · {{ $toko->kota }}, {{ $toko->provinsi }}
            </p>

            <div class="mt-3 divide-y divide-[#EDEDE6]">
                @foreach ($baris as $b)
                    @php
                        $individual = $b->r->tipe === 'individual';
                        $jumlahTampil = old('jumlah', $b->jumlah);
                    @endphp

                    <div class="flex items-center gap-4 py-3">
                        <x-ilustrasi :r="$b->r"
                                     class="h-20 w-20 shrink-0 rounded-xl"
                                     ikon="h-9 w-9"
                                     :sw="1.3" />

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[0.90625rem] font-bold leading-5 text-[#1C2118]">
                                {{ $b->r->nama }}
                            </p>

                            <p class="mt-1 text-sm font-bold leading-5 text-[#2E5B2A]">
                                {{ $rp($b->r->harga) }} / {{ $b->r->satuan }}
                            </p>

                            <p class="mt-0.5 text-[0.71875rem] leading-4 text-[#6B7265]">
                                {{ $individual ? 'Ternak individual, 1 ekor' : 'Stok tersedia ' . $angka($b->r->stok) . ' ' . $b->r->satuan }}
                            </p>
                        </div>

                        @if ($bisaUbahJumlah)
                            <div class="flex w-[8.125rem] shrink-0 flex-col items-center">
                                <span class="text-[0.71875rem] font-medium leading-4 text-[#6B7265]">
                                    Jumlah ({{ $b->r->satuan }})
                                </span>

                                <div class="mt-1.5 flex h-10 w-full items-center justify-between rounded-[0.625rem] border border-[#E4E4DC] bg-white px-2.5">
                                    <button type="button"
                                            data-ubah-jumlah="-1"
                                            class="text-[#4B5245] disabled:opacity-40"
                                            aria-label="Kurangi">
                                        <x-ikon nama="minus" class="h-4 w-4" sw="2.4" />
                                    </button>

                                    <span id="tampil-jumlah" class="text-[0.9375rem] font-bold text-[#1C2118]">
                                        {{ $angka($jumlahTampil) }}
                                    </span>

                                    <button type="button"
                                            data-ubah-jumlah="1"
                                            class="text-[#2E5B2A] disabled:opacity-40"
                                            aria-label="Tambah">
                                        <x-ikon nama="plus" class="h-4 w-4" sw="2.4" />
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="w-[8.5rem] shrink-0 text-right">
                                <p class="text-[0.78125rem] text-[#6B7265]">
                                    {{ $angka($b->jumlah) }} {{ $b->r->satuan }}
                                </p>

                                <p class="mt-0.5 text-[0.9375rem] font-bold text-[#1C2118]">
                                    {{ $rp($b->subtotal) }}
                                </p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @unless ($tunggal)
                <p class="mt-2 text-[0.75rem] text-[#6B7265]">
                    Ingin mengubah jumlah atau barangnya?
                    <a href="{{ $ke('buyer.keranjang.index') }}"
                       class="font-semibold text-[#2E5B2A] hover:underline">
                        Kembali ke keranjang
                    </a>.
                </p>
            @endunless
        </section>

        {{-- Data pembeli --}}
        <section class="min-h-[17.875rem] rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[0.9375rem] font-bold leading-[1.125rem] text-[#1C2118]">
                    Data pembeli
                </h2>

                <button type="button"
                        id="ubah-data"
                        class="text-[0.78125rem] font-semibold text-[#2E5B2A] hover:underline">
                    Ubah data
                </button>
            </div>

            <div class="mt-[0.4rem] grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-x-4">
                <div>
                    <label for="nama_penerima" class="{{ $label }}">Nama lengkap</label>
                    <input id="nama_penerima"
                           name="nama_penerima"
                           value="{{ old('nama_penerima', $u->name) }}"
                           readonly
                           class="{{ $isian }}">
                </div>

                <div>
                    <label for="no_hp_penerima" class="{{ $label }}">Nomor HP / WhatsApp</label>
                    <input id="no_hp_penerima"
                           name="no_hp_penerima"
                           value="{{ old('no_hp_penerima', $u->no_hp) }}"
                           readonly
                           class="{{ $isian }}">
                </div>
            </div>

            <div class="mt-4">
                <label for="alamat_penerima" class="{{ $label }}">Alamat</label>
                <input id="alamat_penerima"
                       name="alamat_penerima"
                       value="{{ old('alamat_penerima', $u->alamat) }}"
                       readonly
                       class="{{ $isian }}">
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-x-4">
                <div>
                    <label for="kota_kabupaten" class="{{ $label }}">Kota/kabupaten</label>
                    <input id="kota_kabupaten"
                           name="kota_kabupaten"
                           value="{{ $kotaPembeli }}"
                           readonly
                           class="{{ $isian }}">
                </div>

                <div>
                    <label for="provinsi" class="{{ $label }}">Provinsi</label>
                    <input id="provinsi"
                           name="provinsi"
                           value="{{ old('provinsi', $u->provinsi) }}"
                           readonly
                           class="{{ $isian }}">
                </div>
            </div>
        </section>

        {{-- Lokasi pengiriman --}}
        <section class="rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5">
            <h2 class="text-[0.9375rem] font-bold text-[#1C2118]">
                Lokasi pengiriman
            </h2>

            <p class="mt-1 text-[0.78125rem] text-[#6B7265]">
                Tentukan titik lokasi penerimaan barang pada peta.
                Kamu bisa mengeklik peta atau menggeser penanda.
            </p>

            @if (! $lokasiTersedia)
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                    Lokasi toko belum tersedia. Peternak perlu menentukan titik lokasi tokonya terlebih dahulu.
                </div>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="button"
                        id="gunakan-lokasi"
                        class="rounded-lg bg-[#2E5B2A] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#1F421C]">
                    Gunakan lokasi saya
                </button>

                <span id="status-lokasi" class="text-xs text-[#6B7265]">
                    Belum ada titik pengiriman dipilih.
                </span>
            </div>

            <div id="peta-pengiriman"
                 class="mt-4 h-[20rem] w-full overflow-hidden rounded-xl border border-[#E4E4DC]">
            </div>

            <p class="mt-2 text-xs leading-5 text-[#6B7265]">
                Pastikan penanda berada di lokasi penerimaan barang yang benar.
            </p>
        </section>

        {{-- Metode pembayaran --}}
        <section class="rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[0.9375rem] font-bold leading-[1.125rem] text-[#1C2118]">
                    Metode pembayaran
                </h2>

                <span class="text-xs text-[#6B7265]">Pilih satu</span>
            </div>

            <div class="mt-[0.65rem] space-y-3">

                {{-- Transfer bank --}}
                <label class="{{ $kartu }}">
                    <input type="radio"
                           name="metode_bayar"
                           value="transfer_bank"
                           class="peer sr-only"
                           @checked($metode === 'transfer_bank')>

                    <span class="{{ $titik }}"></span>

                    <span class="{{ $ubin }}">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-5 9 5"/>
                            <path d="M5 10v8M9.5 10v8M14.5 10v8M19 10v8"/>
                            <path d="M3 20h18"/>
                        </svg>
                    </span>

                    <span class="ml-4 min-w-0 flex-1">
                        <span class="block text-[0.9375rem] font-bold leading-5 text-[#1C2118]">
                            Transfer Bank Manual
                        </span>

                        <span class="mt-0.5 block text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
                            Transfer ke rekening SITERNAK lalu unggah bukti pembayaran untuk diverifikasi admin.
                        </span>
                    </span>

                    <span class="absolute right-[1.125rem] top-[1.125rem] inline-flex h-[1.375rem] items-center rounded-full bg-[#EEEEE8] px-2 text-[0.6875rem] font-semibold text-[#4B5245]">
                        Verifikasi admin
                    </span>
                </label>

                {{-- QRIS --}}
                <label class="{{ $kartu }}">
                    <input type="radio"
                           name="metode_bayar"
                           value="qris"
                           class="peer sr-only"
                           @checked($metode === 'qris')>

                    <span class="{{ $titik }}"></span>

                    <span class="{{ $ubin }}">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <path d="M14 14h3v3h-3zM20 14v3M17 20h4"/>
                        </svg>
                    </span>

                    <span class="ml-4 min-w-0 flex-1">
                        <span class="block text-[0.9375rem] font-bold leading-5 text-[#1C2118]">
                            QRIS
                        </span>

                        <span class="mt-0.5 block text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
                            Bayar menggunakan aplikasi m-banking atau e-wallet sesuai instruksi pembayaran.
                        </span>
                    </span>

                    <span class="absolute right-[1.125rem] top-[1.125rem] inline-flex h-[1.375rem] items-center rounded-full bg-[#EDE7FB] px-2 text-[0.6875rem] font-semibold text-[#6D28D9]">
                        QRIS
                    </span>
                </label>

                {{-- COD --}}
                <label id="kartu-cod"
                       data-nonaktif="{{ $codBisa ? 'false' : 'true' }}"
                       class="{{ $kartu }} data-[nonaktif=true]:cursor-not-allowed data-[nonaktif=true]:border-[1.25px] data-[nonaktif=true]:bg-[#F6F6F2]">

                    <input id="radio-cod"
                           type="radio"
                           name="metode_bayar"
                           value="cod"
                           class="peer sr-only"
                           @checked($metode === 'cod' && $codBisa)
                           @disabled(! $codBisa)>

                    <span class="{{ $titik }} group-data-[nonaktif=true]:border-[#D5D8CF] group-data-[nonaktif=true]:bg-[#EEEEE8]"></span>

                    <span class="{{ $ubin }} group-data-[nonaktif=true]:border-0 group-data-[nonaktif=true]:bg-[#EEEEE8] group-data-[nonaktif=true]:text-[#9AA093]">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="6" width="20" height="12" rx="2"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M6 12h.01M18 12h.01"/>
                        </svg>
                    </span>

                    <span class="ml-4 min-w-0 flex-1">
                        <span id="cod-ya" class="{{ $codBisa ? '' : 'hidden' }}">
                            <span class="block text-[0.9375rem] font-bold leading-5 text-[#1C2118]">
                                COD (Bayar di tempat)
                            </span>

                            <span class="mt-0.5 block text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
                                Bayar tunai saat serah terima langsung dengan peternak.
                                Tersedia karena Anda dan peternak berada di
                                <span data-isi-kota-pembeli>{{ $kotaPembeli }}</span>.
                            </span>
                        </span>

                        <span id="cod-tidak" class="{{ $codBisa ? 'hidden' : '' }}">
                            <span class="block text-[0.9375rem] font-bold leading-5 text-[#6B7265]">
                                COD tidak tersedia
                            </span>

                            <span class="mt-0.5 block text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
                                Kota Anda (<span data-isi-kota-pembeli>{{ $kotaPembeli }}</span>)
                                berbeda dengan peternak ({{ $toko->kota }}).
                                COD hanya untuk transaksi dalam satu kota/kabupaten.
                            </span>
                        </span>
                    </span>

                    <span id="pil-cod"
                          class="{{ $codBisa ? '' : 'hidden' }} absolute right-[1.125rem] top-[1.125rem] inline-flex h-[1.375rem] items-center rounded-full bg-[#FEF3C7] px-2 text-[0.6875rem] font-semibold text-[#B45309]">
                        Satu kota/kabupaten
                    </span>
                </label>
            </div>
        </section>
    </div>

    {{-- ================= KOLOM KANAN ================= --}}
    <div class="space-y-5">

        {{-- Rincian pembayaran --}}
        <section class="rounded-[0.875rem] border border-[#E4E4DC] bg-white px-5 pb-4 pt-5">
            <h2 class="text-[0.9375rem] font-bold leading-[1.125rem] text-[#1C2118]">
                Rincian pembayaran
            </h2>

            <dl class="mt-4 space-y-3 text-[0.8125rem] leading-[1.125rem]">
                @foreach ($baris as $b)
                    <div class="flex justify-between gap-3">
                        <dt class="min-w-0 text-[#6B7265]">
                            <span class="block truncate">
                                {{ \Illuminate\Support\Str::words($b->r->nama, 4, '') }}
                            </span>

                            <span class="text-[0.71875rem]">
                                {{ $rp($b->r->harga) }} ×
                                <span @if ($bisaUbahJumlah) id="rin-jumlah" @endif>
                                    {{ $angka(old('jumlah', $b->jumlah)) }}
                                </span>
                                {{ $b->r->satuan }}
                            </span>
                        </dt>

                        <dd @if ($bisaUbahJumlah) id="rin-subtotal" @endif
                            class="shrink-0 font-medium text-[#1C2118]">
                            {{ $rp($b->r->harga * old('jumlah', $b->jumlah)) }}
                        </dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-4 space-y-3 border-t border-[#EDEDE6] pt-4 text-[0.8125rem]">
                <div class="flex justify-between gap-3">
                    <span class="text-[#6B7265]">Subtotal barang</span>

                    <span id="rin-subtotal-semua" class="font-medium text-[#1C2118]">
                        {{ $rp($subtotalAwal) }}
                    </span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6B7265]">Jarak pengiriman</span>

                    <span id="rin-jarak" class="font-medium text-[#1C2118]">
                        Belum dihitung
                    </span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6B7265]">Ongkos kirim</span>

                    <span id="rin-ongkir" class="font-medium text-[#1C2118]">
                        Belum dihitung
                    </span>
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-[#6B7265]">Biaya layanan</span>

                    <span id="rin-layanan" class="font-medium text-[#1C2118]">
                        {{ $rp(0) }}
                    </span>
                </div>
            </div>

            <div class="mt-4 border-t border-[#EDEDE6] pt-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[0.84375rem] font-bold text-[#1C2118]">
                        Total pembayaran
                    </span>

                    <span id="rin-total"
                          data-subtotal="{{ $subtotalAwal }}"
                          class="text-[1.375rem] font-extrabold leading-7 text-[#2E5B2A]">
                        {{ $rp($subtotalAwal) }}
                    </span>
                </div>

                <p id="status-ongkir"
                   class="mt-2 text-[0.71875rem] leading-4 text-[#6B7265]">
                    Tentukan lokasi pengiriman untuk menghitung ongkir.
                </p>
            </div>

            <button type="submit"
                    id="tombol-pesan"
                    disabled
                    class="mt-[0.7rem] h-12 w-full rounded-[0.625rem] bg-[#2E5B2A] text-[0.9375rem] font-semibold text-white hover:bg-[#1F421C] disabled:cursor-not-allowed disabled:opacity-50">
                Buat Pesanan
            </button>
        </section>

        {{-- Setelah pesanan dibuat --}}
        @php
            $langkah = [
                'cod' => [
                    'Peternak mengonfirmasi pesanan Anda.',
                    'Sepakati waktu dan lokasi serah terima langsung dengan peternak.',
                    'Bayar tunai saat serah terima. Peternak menandai pesanan lunas.',
                    'Pesanan selesai setelah proses serah terima.',
                ],
                'qris' => [
                    'Peternak mengonfirmasi pesanan Anda.',
                    'Lakukan pembayaran melalui QRIS sesuai nominal yang tertera.',
                    'Pembayaran menunggu konfirmasi sesuai mekanisme SITERNAK.',
                    'Pesanan selesai setelah pembayaran dan serah terima.',
                ],
                'transfer_bank' => [
                    'Peternak mengonfirmasi pesanan Anda.',
                    'Transfer sesuai nominal ke rekening SITERNAK.',
                    'Pembayaran diverifikasi admin.',
                    'Pesanan selesai setelah proses serah terima.',
                ],
            ];
        @endphp

        <section class="min-h-[18.125rem] rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5">
            <h2 class="text-[0.9375rem] font-bold leading-[1.125rem] text-[#1C2118]">
                Setelah pesanan dibuat
            </h2>

            @foreach ($langkah as $kunci => $daftar)
                <ol data-langkah-metode="{{ $kunci }}"
                    class="mt-[0.9rem] {{ $metode === $kunci ? '' : 'hidden' }}">

                    @foreach ($daftar as $i => $teks)
                        <li class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#E9F1E6] text-xs font-bold text-[#2E5B2A]">
                                    {{ $i + 1 }}
                                </span>

                                @unless ($loop->last)
                                    <span class="mb-[4px] mt-[2px] w-0 flex-1 border-l-[1.5px] border-[#E4E4DC]"></span>
                                @endunless
                            </div>

                            <p class="flex min-h-6 items-center text-[0.78125rem] leading-[1.125rem] text-[#4B5245] {{ $loop->last ? '' : 'pb-[1.375rem]' }}">
                                {{ $teks }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            @endforeach
        </section>
    </div>
</form>
@endsection

@push('scripts')
<link rel="stylesheet"
      href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
      crossorigin="">

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""></script>

<script>
(function () {
    var f = document.getElementById('form-pesan');

    if (!f) return;

    var jumlah = f.querySelector('[name=jumlah]');
    var ubah = f.dataset.mode === 'ubah' && jumlah;

    var harga = parseFloat(f.dataset.harga) || 0;
    var stok = parseFloat(f.dataset.stok) || 0;

    var kota = f.querySelector('[name=kota_kabupaten]');
    var kotaPenjual = f.dataset.kotaPenjual;

    var radioCod = document.getElementById('radio-cod');
    var kartuCod = document.getElementById('kartu-cod');

    var inputLat = document.getElementById('buyer_latitude');
    var inputLng = document.getElementById('buyer_longitude');

    var statusLokasi = document.getElementById('status-lokasi');
    var statusOngkir = document.getElementById('status-ongkir');
    var tombolPesan = document.getElementById('tombol-pesan');

    var totalElement = document.getElementById('rin-total');
    var totalAwal = parseFloat(totalElement.dataset.subtotal) || 0;

    var ongkirUrl = @json(route('buyer.pemesanan.hitung-ongkir'));

    var lokasiTokoAda = @json($lokasiTersedia);
    var latitudeToko = @json($lokasiTersedia ? (float) $lokasiToko->latitude : null);
    var longitudeToko = @json($lokasiTersedia ? (float) $lokasiToko->longitude : null);

    var uang = function (n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    };

    var kunci = function (v) {
        return (v || '')
            .toLowerCase()
            .trim()
            .replace(/^(kota|kabupaten|kab\.?)\s+/, '')
            .trim();
    };

    function subtotalSekarang() {
        if (ubah) {
            return harga * (parseFloat(jumlah.value) || 1);
        }

        return totalAwal;
    }

    function resetOngkir() {
        document.getElementById('rin-jarak').textContent = 'Belum dihitung';
        document.getElementById('rin-ongkir').textContent = 'Belum dihitung';
        document.getElementById('rin-layanan').textContent = uang(0);

        totalElement.textContent = uang(subtotalSekarang());

        statusOngkir.textContent =
            'Tentukan lokasi pengiriman untuk menghitung ongkir.';

        tombolPesan.disabled = true;
    }

    function langkah() {
        var terpilih = f.querySelector('[name=metode_bayar]:checked');

        document.querySelectorAll('[data-langkah-metode]').forEach(function (ol) {
            ol.classList.toggle(
                'hidden',
                !terpilih || ol.dataset.langkahMetode !== terpilih.value
            );
        });
    }

    function hitungJumlah() {
        if (!ubah) return;

        var n = parseFloat(jumlah.value) || 1;
        var teks = n.toLocaleString('id-ID');

        var tampil = document.getElementById('tampil-jumlah');

        if (tampil) {
            tampil.textContent = teks;
        }

        document.getElementById('rin-jumlah').textContent = teks;
        document.getElementById('rin-subtotal').textContent = uang(harga * n);

        f.querySelectorAll('[data-ubah-jumlah]').forEach(function (b) {
            b.disabled = b.dataset.ubahJumlah === '-1'
                ? n <= 1
                : n >= stok;
        });
    }

    function hitungOngkir() {
        if (!inputLat.value || !inputLng.value) return;

        if (!lokasiTokoAda) {
            statusOngkir.textContent =
                'Lokasi toko belum ditentukan oleh peternak.';

            tombolPesan.disabled = true;
            return;
        }

        statusLokasi.textContent = 'Lokasi dipilih.';
        statusOngkir.textContent = 'Sedang menghitung rute jalan...';

        tombolPesan.disabled = true;

        var formData = new FormData(f);

        fetch(ongkirUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': f.querySelector('[name=_token]').value,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.message || 'Gagal menghitung ongkir.');
                }

                return data;
            });
        })
        .then(function (data) {
            // Pastikan koordinat belum berubah saat permintaan berlangsung.
            if (
                inputLat.value !== formData.get('buyer_latitude') ||
                inputLng.value !== formData.get('buyer_longitude')
            ) {
                return;
            }

            var subtotal = subtotalSekarang();
            var biayaOngkir = Number(data.shipping_cost);
            var biayaLayanan = Number(data.service_fee);

            var total = subtotal + biayaOngkir + biayaLayanan;

            document.getElementById('rin-jarak').textContent =
                Number(data.distance_km).toLocaleString('id-ID') + ' km';

            document.getElementById('rin-ongkir').textContent =
                uang(biayaOngkir);

            document.getElementById('rin-layanan').textContent =
                uang(biayaLayanan);

            totalElement.textContent = uang(total);

            statusOngkir.textContent =
                'Ongkir berhasil dihitung berdasarkan jarak rute jalan.';

            tombolPesan.disabled = false;
        })
        .catch(function (error) {
            resetOngkir();

            statusOngkir.textContent = error.message;
            statusLokasi.textContent = 'Gagal menghitung ongkir.';
        });
    }

    var peta = L.map('peta-pengiriman');

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(peta);

    var pusatAwal = lokasiTokoAda
        ? [latitudeToko, longitudeToko]
        : [-2.5, 118];

    peta.setView(pusatAwal, lokasiTokoAda ? 13 : 5);

    var penanda = null;
    var timerOngkir = null;
    var nomorPermintaan = 0;

    function jadwalkanHitungOngkir() {
        clearTimeout(timerOngkir);

        timerOngkir = setTimeout(function () {
            hitungOngkir();
        }, 500);
    }

    function pilihLokasi(lat, lng) {
        inputLat.value = lat;
        inputLng.value = lng;

        if (!penanda) {
            penanda = L.marker([lat, lng], {
                draggable: true
            }).addTo(peta);

            penanda.on('dragend', function (event) {
                var posisi = event.target.getLatLng();

                pilihLokasi(posisi.lat, posisi.lng);
            });
        } else {
            penanda.setLatLng([lat, lng]);
        }

        peta.setView([lat, lng], 16);

        statusLokasi.textContent = 'Titik lokasi sudah dipilih.';

        nomorPermintaan++;
        resetOngkir();

        jadwalkanHitungOngkir();
    }

    peta.on('click', function (event) {
        pilihLokasi(event.latlng.lat, event.latlng.lng);
    });

    document.getElementById('gunakan-lokasi').addEventListener('click', function () {
        if (!navigator.geolocation) {
            statusLokasi.textContent =
                'Browser tidak mendukung lokasi otomatis.';

            return;
        }

        statusLokasi.textContent = 'Mengambil lokasi perangkat...';

        navigator.geolocation.getCurrentPosition(
            function (posisi) {
                pilihLokasi(
                    posisi.coords.latitude,
                    posisi.coords.longitude
                );
            },
            function () {
                statusLokasi.textContent =
                    'Lokasi tidak dapat diakses. Silakan pilih titik pada peta.';
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    });

    f.querySelectorAll('[data-ubah-jumlah]').forEach(function (b) {
        b.addEventListener('click', function () {
            var n = (parseFloat(jumlah.value) || 1) +
                parseInt(b.dataset.ubahJumlah, 10);

            jumlah.value = Math.min(stok, Math.max(1, n));

            hitungJumlah();

            nomorPermintaan++;
            resetOngkir();

            if (inputLat.value && inputLng.value) {
                jadwalkanHitungOngkir();
            }
        });
    });

    f.querySelectorAll('[name=metode_bayar]').forEach(function (r) {
        r.addEventListener('change', langkah);
    });

    kota.addEventListener('input', function () {
        var boleh = kunci(kota.value) === kunci(kotaPenjual);

        kartuCod.dataset.nonaktif = boleh ? 'false' : 'true';
        radioCod.disabled = !boleh;

        document.getElementById('cod-ya').classList.toggle('hidden', !boleh);
        document.getElementById('cod-tidak').classList.toggle('hidden', boleh);
        document.getElementById('pil-cod').classList.toggle('hidden', !boleh);

        document.querySelectorAll('[data-isi-kota-pembeli]').forEach(function (e) {
            e.textContent = kota.value;
        });

        if (!boleh && radioCod.checked) {
            f.querySelector('[name=metode_bayar][value=qris]').checked = true;
        }

        langkah();
    });

    document.getElementById('ubah-data').addEventListener('click', function () {
        f.querySelectorAll('.data-pembeli').forEach(function (i) {
            i.readOnly = false;
        });

        f.querySelector('[name=nama_penerima]').focus();

        this.textContent = 'Sedang mengubah';
        this.disabled = true;
    });

    f.addEventListener('submit', function (event) {
        if (!inputLat.value || !inputLng.value) {
            event.preventDefault();

            alert('Tentukan titik lokasi pengiriman pada peta terlebih dahulu.');

            return;
        }

        if (tombolPesan.disabled) {
            event.preventDefault();

            alert('Tunggu sampai perhitungan ongkir berhasil.');

            return;
        }

        tombolPesan.disabled = true;
        tombolPesan.textContent = 'Memproses pesanan...';
    });

    // Pulihkan titik lokasi jika halaman kembali dengan validasi gagal.
    if (inputLat.value && inputLng.value) {
        var latLama = parseFloat(inputLat.value);
        var lngLama = parseFloat(inputLng.value);

        if (
            Number.isFinite(latLama) &&
            Number.isFinite(lngLama) &&
            latLama >= -90 &&
            latLama <= 90 &&
            lngLama >= -180 &&
            lngLama <= 180
        ) {
            pilihLokasi(latLama, lngLama);
        }
    } else {
        tombolPesan.disabled = true;
    }

    hitungJumlah();
    langkah();

    setTimeout(function () {
        peta.invalidateSize();
    }, 300);
})();
</script>
@endpush
@extends('layouts.buyer')

@section('title', 'Keranjang Saya')

@section('content')
@php
    $ke = fn (string $nama, array $param = []) => Route::has($nama) ? route($nama, $param) : '#';
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $angka = fn ($n) => number_format((float) $n, fmod((float) $n, 1) == 0 ? 0 : 2, ',', '.');
@endphp

{{-- Breadcrumb + judul --}}
<nav class="flex items-center text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
    <a href="{{ $ke('buyer.beranda') }}" class="hover:underline">Beranda</a>
    <x-ikon nama="chevronr" class="mx-2 h-3 w-3 text-[#9AA093]" sw="2.2" />
    <span class="font-semibold text-[#1C2118]">Keranjang Saya</span>
</nav>
<h1 class="mt-3 text-[1.75rem] font-extrabold leading-[2.125rem] text-[#1C2118]">Keranjang saya</h1>
<p class="mt-[0.4375rem] text-sm leading-5 text-[#6B7265]">Centang barang yang ingin dipesan. Barang dari satu toko dipesan dalam satu pesanan.</p>

{{-- Area yang diperbarui tanpa memuat ulang halaman (lihat skrip di bawah) --}}
<div id="keranjang-area" data-total="{{ $total }}" style="transition: opacity .15s">

@if (session('success') || session('error'))
    <p class="mt-3 rounded-lg border px-3 py-2 text-[0.8125rem] {{ session('error') ? 'border-red-200 bg-red-50 text-red-800' : 'border-[#CFE3C9] bg-[#EEF6EB] text-[#1F421C]' }}">{{ session('success') ?? session('error') }}</p>
@endif

<div class="mt-6 grid grid-cols-[minmax(0,1fr)_17.75rem] items-start gap-6">
    <div class="space-y-5">
        @forelse ($grup as $penjualId => $baris)
            @php $pertama = $baris->first()->r; @endphp
            <section data-grup class="overflow-hidden rounded-[0.875rem] border border-[#E4E4DC] bg-white">
                {{-- Kepala peternak --}}
                <header class="flex h-[3.5rem] items-center gap-3 border-b border-[#EDEDE6] px-5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#D5E4CF] text-[0.76rem] font-bold text-[#2E5B2A]">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($pertama->penjual, 0, 2)) }}</span>
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-[#1C2118]">{{ $pertama->penjual }}</p>
                        <p class="mt-0.5 flex items-center gap-1 text-[0.71875rem] text-[#6B7265]"><x-ikon nama="pin" class="h-3 w-3" /> {{ $pertama->kota }}, {{ $pertama->provinsi }}</p>
                    </div>
                </header>

                {{-- Barang --}}
                <div class="divide-y divide-[#EDEDE6]">
                    @foreach ($baris as $x)
                        @php $r = $x->r; @endphp
                        <article data-item data-id="{{ $x->id }}" data-harga="{{ $r->harga }}" data-stok="{{ $r->stok }}" data-jumlah="{{ $x->jumlah }}"
                                 class="flex items-center gap-4 px-5 py-4 transition-opacity">
                            {{-- Kotak centang: ikut dipesan atau tidak (terhubung ke form "Pesan" milik toko ini) --}}
                            <input type="checkbox" name="keranjang[]" value="{{ $x->id }}" form="pesan-{{ $penjualId }}" checked data-pilih
                                   class="h-[1.125rem] w-[1.125rem] shrink-0 cursor-pointer accent-[#2E5B2A]" aria-label="Pilih barang ini">

                            <x-ilustrasi :r="$r" class="h-[4.5rem] w-[4.5rem] shrink-0 rounded-xl" ikon="h-9 w-9" />

                            <div class="min-w-0 flex-1">
                                <a href="{{ $ke('buyer.katalog.show', [$r->tipe, $r->id]) }}" class="line-clamp-2 text-sm font-semibold leading-[1.1875rem] text-[#1C2118] hover:underline">{{ $r->nama }}</a>
                                <p class="mt-1 text-xs text-[#6B7265]">{{ $rp($r->harga) }} / {{ $r->satuan }} · Stok {{ $angka($r->stok) }}</p>
                                <form method="POST" action="{{ route('buyer.keranjang.hapus', $x->id) }}" data-aksi="hapus" class="mt-1.5">
                                    @csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-[#B42318] hover:underline">Hapus</button>
                                </form>
                            </div>

                            {{-- Jumlah (− n +) --}}
                            <div class="flex h-10 items-center rounded-[0.625rem] border border-[#E4E4DC] bg-white">
                                <form method="POST" action="{{ route('buyer.keranjang.ubah', $x->id) }}" data-aksi="ubah" data-arah="-1">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="jumlah" value="{{ max(1, $x->jumlah - 1) }}">
                                    <button class="flex h-10 w-9 items-center justify-center text-lg text-[#4B5245] disabled:opacity-40" @disabled($x->jumlah <= 1) aria-label="Kurangi">−</button>
                                </form>
                                <span data-qty class="w-9 text-center text-sm font-semibold text-[#1C2118]">{{ $angka($x->jumlah) }}</span>
                                <form method="POST" action="{{ route('buyer.keranjang.ubah', $x->id) }}" data-aksi="ubah" data-arah="1">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="jumlah" value="{{ $x->jumlah + 1 }}">
                                    <button class="flex h-10 w-9 items-center justify-center text-lg text-[#4B5245] disabled:opacity-40" @disabled($x->jumlah >= $r->stok) aria-label="Tambah">+</button>
                                </form>
                            </div>

                            <div class="w-[7.5rem] text-right">
                                <p data-subtotal class="text-[1.0625rem] font-bold text-[#2E5B2A]">{{ $rp($x->subtotal) }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                <footer class="flex min-h-[3.5rem] items-center justify-between gap-3 border-t border-[#EDEDE6] bg-[#FAFAF7] px-5 py-2 text-[0.8125rem]">
                    <span class="text-[#6B7265]"><span data-grup-jumlah>{{ $baris->count() }}</span> barang dipilih</span>
                    <div class="flex items-center gap-4">
                        <span data-grup-subtotal class="font-bold text-[#1C2118]">{{ $rp($baris->sum('subtotal')) }}</span>
                        <form id="pesan-{{ $penjualId }}" method="GET" action="{{ $ke('buyer.pemesanan.create') }}">
                            <button type="submit" data-pesan
                                    class="inline-flex h-9 items-center rounded-lg bg-[#2E5B2A] px-5 text-xs font-semibold text-white hover:bg-[#1F421C] disabled:cursor-not-allowed disabled:opacity-40">
                                Pesan (<span data-grup-jumlah>{{ $baris->count() }}</span>)
                            </button>
                        </form>
                    </div>
                </footer>
            </section>
        @empty
            <div class="rounded-[0.875rem] border border-[#E4E4DC] bg-white px-8 py-14 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#E9F1E6] text-[#2E5B2A]"><x-ikon nama="cart" class="h-6 w-6" sw="1.8" /></span>
                <h2 class="mt-4 text-base font-bold text-[#1C2118]">Keranjang masih kosong</h2>
                <p class="mt-1 text-sm text-[#6B7265]">Telusuri katalog dan tekan ikon keranjang pada batch atau hasil ternak yang Anda minati.</p>
                <a href="{{ $ke('buyer.katalog.index') }}" class="mt-6 inline-flex h-11 items-center rounded-[0.625rem] bg-[#2E5B2A] px-6 text-sm font-semibold text-white hover:bg-[#1F421C]">Jelajahi Katalog</a>
            </div>
        @endforelse
    </div>

    {{-- Catatan --}}
    <aside class="space-y-4">
        <div class="rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5">
            <h2 class="text-base font-bold text-[#1C2118]">Ringkasan</h2>
            <p class="mt-3 flex justify-between text-[0.8125rem]"><span class="text-[#6B7265]">Jumlah barang</span><span class="font-semibold text-[#1C2118]">{{ $total }}</span></p>
            <p class="mt-1.5 flex justify-between text-[0.8125rem]"><span class="text-[#6B7265]">Jumlah peternak</span><span class="font-semibold text-[#1C2118]">{{ $grup->count() }}</span></p>
            <a href="{{ $ke('buyer.katalog.index') }}" class="mt-4 flex h-11 items-center justify-center rounded-[0.625rem] border border-[#2E5B2A] text-sm font-semibold text-[#2E5B2A] hover:bg-[#E9F1E6]">Lanjut belanja</a>
        </div>

        <div class="flex gap-3 rounded-[0.875rem] border border-[#E4E4DC] bg-white p-5 text-[0.78125rem] leading-[1.125rem] text-[#6B7265]">
            <x-ikon nama="info" class="mt-0.5 h-5 w-5 shrink-0 text-[#2E5B2A]" />
            <p>Satu pesanan hanya untuk satu toko, tapi boleh berisi beberapa barang. Untuk toko lain, tekan <b class="text-[#1C2118]">Pesan</b> di kotak toko itu. Ternak individual (satu ekor) lewat tombol <b class="text-[#1C2118]">Pesan Sekarang</b> di halaman detail.</p>
        </div>
    </aside>
</div>

</div>
@endsection

@push('scripts')
<script>
    // Kotak centang, tombol − / + dan Hapus bekerja TANPA memuat ulang halaman: angka berubah seketika,
    // permintaan dikirim di latar belakang, lalu isi keranjang disinkronkan dengan data server.
    // Kalau ada yang gagal, otomatis kembali ke muat ulang biasa.
    (function () {
        var area = document.getElementById('keranjang-area');
        if (!area || !window.fetch || !window.DOMParser || !window.FormData) { return; }

        var uang = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
        var angka = function (n) { return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 }); };
        var antrian = Promise.resolve();
        var tertunda = 0;

        // Angka merah di ikon keranjang (bar atas)
        function lencanaHeader(total) {
            var tautan = document.querySelector('header a[aria-label="Keranjang"]');
            if (!tautan) { return; }
            var lencana = tautan.querySelector('span[class*="rounded-full"]');
            if (total > 0) {
                if (!lencana) {
                    lencana = document.createElement('span');
                    lencana.className = 'absolute -right-2 -top-2 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-[#2E5B2A] px-1 text-[0.625rem] font-bold text-white';
                    tautan.appendChild(lencana);
                }
                lencana.textContent = total;
            } else if (lencana) {
                lencana.remove();
            }
        }

        // Subtotal dan tombol "Pesan (n)" per toko: hanya menghitung barang yang dicentang
        function segarkanGrup(grup) {
            var n = 0, total = 0;
            grup.querySelectorAll('[data-item]').forEach(function (b) {
                var cek = b.querySelector('[data-pilih]');
                if (cek && cek.checked) {
                    n++;
                    total += parseFloat(b.dataset.harga) * parseFloat(b.dataset.jumlah);
                }
            });
            grup.querySelector('[data-grup-subtotal]').textContent = uang(total);
            grup.querySelectorAll('[data-grup-jumlah]').forEach(function (e) { e.textContent = n; });
            var tombol = grup.querySelector('[data-pesan]');
            if (tombol) { tombol.disabled = n === 0; }
        }

        // Perbarui satu baris langsung di layar (sebelum server menjawab)
        function segarkanBaris(a) {
            var j = parseFloat(a.dataset.jumlah), h = parseFloat(a.dataset.harga), s = parseFloat(a.dataset.stok);
            a.querySelector('[data-qty]').textContent = angka(j);
            a.querySelector('[data-subtotal]').textContent = uang(h * j);
            a.querySelectorAll('form[data-arah]').forEach(function (f) {
                f.querySelector('button').disabled = f.dataset.arah === '-1' ? j <= 1 : j >= s;
            });
            segarkanGrup(a.closest('[data-grup]'));
        }

        // Tukar isi area dengan versi terbaru dari server (centang yang dilepas tetap terlepas)
        function tukar(html) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var baru = doc.getElementById('keranjang-area');
            if (!baru) { window.location.reload(); return; }

            var dilepas = [];
            area.querySelectorAll('[data-item]').forEach(function (b) {
                var cek = b.querySelector('[data-pilih]');
                if (cek && !cek.checked) { dilepas.push(b.dataset.id); }
            });

            area.innerHTML = baru.innerHTML;
            area.dataset.total = baru.dataset.total;
            area.style.opacity = '';

            dilepas.forEach(function (id) {
                var b = area.querySelector('[data-item][data-id="' + id + '"]');
                if (b) { b.querySelector('[data-pilih]').checked = false; }
            });
            area.querySelectorAll('[data-grup]').forEach(function (g) { segarkanGrup(g); });
            lencanaHeader(parseInt(baru.dataset.total, 10) || 0);
        }

        // Kirim berurutan; area hanya ditukar setelah semua permintaan selesai (aman bila diklik berkali-kali)
        function kirim(form, data) {
            tertunda++;
            antrian = antrian
                .then(function () {
                    return fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                })
                .then(function (r) { if (!r.ok) { throw new Error('status ' + r.status); } return r.text(); })
                .then(function (html) { tertunda--; if (tertunda === 0) { tukar(html); } })
                .catch(function () { tertunda = 0; window.location.reload(); });
        }

        area.addEventListener('change', function (e) {
            if (e.target.matches && e.target.matches('[data-pilih]')) {
                segarkanGrup(e.target.closest('[data-grup]'));
            }
        });

        area.addEventListener('submit', function (e) {
            var form = e.target;
            var aksi = form.dataset ? form.dataset.aksi : null;
            if (!aksi) { return; }   // form "Pesan" milik toko: kirim biasa

            e.preventDefault();
            var baris = form.closest('[data-item]');
            var data = new FormData(form);

            if (aksi === 'ubah') {
                var sekarang = parseFloat(baris.dataset.jumlah);
                var stok = parseFloat(baris.dataset.stok);
                var baru = Math.min(stok, Math.max(1, sekarang + parseInt(form.dataset.arah, 10)));
                if (baru === sekarang) { return; }
                baris.dataset.jumlah = baru;
                data.set('jumlah', baru);
                segarkanBaris(baris);
            } else if (aksi === 'hapus') {
                baris.style.opacity = '0.4';
            }

            kirim(form, data);
        });

        area.querySelectorAll('[data-grup]').forEach(function (g) { segarkanGrup(g); });
    })();
</script>
@endpush

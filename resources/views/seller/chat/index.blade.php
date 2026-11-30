@extends('layouts.seller')

@section('title', 'Chat dengan Pembeli')

@section('content')
<div
    id="daftar-percakapan"
    data-updates-url="{{ route('seller.chat.updates') }}"
    data-show-url="{{ url('seller/chat') }}"
    class="mx-auto max-w-5xl"
>

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#1C2118]">
            Chat dengan Pembeli
        </h1>

        <p class="mt-1 text-sm text-[#6B7265]">
            Kelola percakapan dan balas pertanyaan dari pembeli.
        </p>
    </div>

    {{-- Daftar percakapan --}}
    <div class="overflow-hidden rounded-2xl border border-[#E4E4DC] bg-white">

        <div class="flex items-center justify-between border-b border-[#E4E4DC] px-6 py-4">
            <h2 class="font-semibold text-[#1C2118]">
                Semua Percakapan
            </h2>

            <span
                id="jumlah-percakapan"
                class="rounded-full bg-[#E9F1E6] px-3 py-1 text-xs font-semibold text-[#2E5B2A]"
            >
                {{ $percakapan->count() }} Percakapan
            </span>
        </div>

        <div id="isi-daftar-percakapan">

            @forelse ($percakapan as $conversation)

                <a
                    href="{{ route('seller.chat.show', $conversation->id) }}"
                    class="flex items-center gap-4 border-b border-[#F0F0EA] px-6 py-5 transition hover:bg-[#F8FAF6]"
                >

                    {{-- Avatar --}}
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#E9F1E6] text-lg font-bold text-[#2E5B2A]">
                        {{ mb_strtoupper(mb_substr($conversation->buyer->name ?? 'P', 0, 1)) }}
                    </div>

                    {{-- Informasi pembeli --}}
                    <div class="min-w-0 flex-1">

                        <div class="flex items-center justify-between gap-3">

                            <h3 class="truncate font-semibold text-[#1C2118]">
                                {{ $conversation->buyer->name ?? 'Pembeli' }}
                            </h3>

                            @if ($conversation->latestMessage)
                                <span class="shrink-0 text-xs text-[#9AA093]">
                                    {{ $conversation->latestMessage->created_at->format('d/m/Y H:i') }}
                                </span>
                            @endif

                        </div>

                        <div class="mt-1 flex items-center justify-between gap-3">

                            <p class="truncate text-sm text-[#6B7265]">

                                @if ($conversation->latestMessage)

                                    @if ((int) $conversation->latestMessage->sender_id === (int) auth()->id())
                                        Anda:
                                    @endif

                                    {{ $conversation->latestMessage->message }}

                                @else
                                    Belum ada pesan.
                                @endif

                            </p>

                            {{-- Badge pesan belum dibaca --}}
                            @if ($conversation->unread_count > 0)
                                <span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#2E5B2A] px-1.5 text-xs font-bold text-white">
                                    {{ $conversation->unread_count }}
                                </span>
                            @endif

                        </div>

                    </div>

                    {{-- Ikon panah --}}
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        class="h-5 w-5 shrink-0 text-[#9AA093]"
                    >
                        <path
                            d="m9 18 6-6-6-6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>

                </a>

            @empty

                <div data-empty-state class="px-6 py-16 text-center">

                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#E9F1E6]">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            class="h-8 w-8 text-[#2E5B2A]"
                        >
                            <path
                                d="M4 5h16v12H9l-5 4V5Z"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                            <path
                                d="M8 9h8M8 13h5"
                                stroke-linecap="round"
                            />
                        </svg>

                    </div>

                    <h3 class="mt-4 font-semibold text-[#1C2118]">
                        Belum Ada Percakapan
                    </h3>

                    <p class="mx-auto mt-2 max-w-sm text-sm text-[#6B7265]">
                        Belum ada pembeli yang menghubungi toko kamu.
                        Percakapan akan muncul di sini ketika pembeli mulai mengirim pesan.
                    </p>

                </div>

            @endforelse

        </div>

    </div>

</div>

{{-- AUTO UPDATE DAFTAR PERCAKAPAN SELLER --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const daftar = document.getElementById('daftar-percakapan');

    if (!daftar) return;

    const wadah = document.getElementById('isi-daftar-percakapan');
    const jumlah = document.getElementById('jumlah-percakapan');

    const updatesUrl = daftar.dataset.updatesUrl;

    let sedangMemuat = false;

    // Membuat elemen dengan teks yang aman.
    function buatElemen(tag, className, isi = '') {

        const elemen = document.createElement(tag);

        elemen.className = className;
        elemen.textContent = isi;

        return elemen;
    }

    // Menampilkan keadaan daftar kosong.
    function tampilkanKosong() {

        wadah.innerHTML = '';

        const pembungkus = buatElemen(
            'div',
            'px-6 py-16 text-center'
        );

        const judul = buatElemen(
            'h3',
            'font-semibold text-[#1C2118]',
            'Belum Ada Percakapan'
        );

        const keterangan = buatElemen(
            'p',
            'mx-auto mt-2 max-w-sm text-sm text-[#6B7265]',
            'Belum ada pembeli yang menghubungi toko kamu. Percakapan akan muncul di sini ketika pembeli mulai mengirim pesan.'
        );

        pembungkus.append(judul, keterangan);

        wadah.appendChild(pembungkus);
    }

    // Membuat satu baris percakapan.
    function buatPercakapan(item) {

        const link = document.createElement('a');

        link.href = item.url;

        link.className =
            'flex items-center gap-4 border-b border-[#F0F0EA] px-6 py-5 transition hover:bg-[#F8FAF6]';

        // Avatar pembeli.
        const avatar = buatElemen(
            'div',
            'flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#E9F1E6] text-lg font-bold text-[#2E5B2A]',
            (item.name || 'P').substring(0, 1).toUpperCase()
        );

        // Informasi pembeli.
        const informasi = buatElemen(
            'div',
            'min-w-0 flex-1'
        );

        const bagianAtas = buatElemen(
            'div',
            'flex items-center justify-between gap-3'
        );

        const nama = buatElemen(
            'h3',
            'truncate font-semibold text-[#1C2118]',
            item.name || 'Pembeli'
        );

        const waktu = buatElemen(
            'span',
            'shrink-0 text-xs text-[#9AA093]',
            item.time || ''
        );

        bagianAtas.append(nama, waktu);

        const bagianBawah = buatElemen(
            'div',
            'mt-1 flex items-center justify-between gap-3'
        );

        let pesanTerakhir = item.latest_message || 'Belum ada pesan.';

        if (item.sender_is_me && item.latest_message) {
            pesanTerakhir = 'Anda: ' + pesanTerakhir;
        }

        const pesan = buatElemen(
            'p',
            'truncate text-sm text-[#6B7265]',
            pesanTerakhir
        );

        bagianBawah.appendChild(pesan);

        // Badge pesan belum dibaca.
        const unread = Number(item.unread_count || 0);

        if (unread > 0) {

            const badge = buatElemen(
                'span',
                'flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#2E5B2A] px-1.5 text-xs font-bold text-white',
                unread > 99 ? '99+' : String(unread)
            );

            bagianBawah.appendChild(badge);
        }

        informasi.append(bagianAtas, bagianBawah);

        // Ikon panah.
        const ikon = document.createElement('svg');

        ikon.setAttribute('viewBox', '0 0 24 24');
        ikon.setAttribute('fill', 'none');
        ikon.setAttribute('stroke', 'currentColor');
        ikon.setAttribute('stroke-width', '1.8');

        ikon.className =
            'h-5 w-5 shrink-0 text-[#9AA093]';

        const garis = document.createElement('path');

        garis.setAttribute('d', 'm9 18 6-6-6-6');
        garis.setAttribute('stroke-linecap', 'round');
        garis.setAttribute('stroke-linejoin', 'round');

        ikon.appendChild(garis);

        link.append(avatar, informasi, ikon);

        return link;
    }

    // Memperbarui daftar percakapan.
    async function perbaruiDaftar() {

        if (document.hidden || sedangMemuat) return;

        sedangMemuat = true;

        try {

            const response = await fetch(updatesUrl, {
                method: 'GET',

                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },

                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil daftar percakapan.');
            }

            const data = await response.json();

            const percakapan = data.conversations || [];

            // Perbarui jumlah percakapan.
            jumlah.textContent =
                percakapan.length + ' Percakapan';

            // Jika belum ada percakapan.
            if (percakapan.length === 0) {
                tampilkanKosong();
                return;
            }

            // Buat daftar terbaru.
            const fragment = document.createDocumentFragment();

            percakapan.forEach(item => {

                fragment.appendChild(
                    buatPercakapan(item)
                );

            });

            wadah.replaceChildren(fragment);

        } catch (error) {

            console.error(
                'Gagal memperbarui daftar chat Seller:',
                error
            );

        } finally {

            sedangMemuat = false;

        }
    }

    // Periksa pesan baru setiap 3 detik.
    setInterval(perbaruiDaftar, 3000);

});
</script>
@endsection
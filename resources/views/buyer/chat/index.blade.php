@extends('layouts.buyer')

@section('title', 'Pesan')

@section('content')
<div class="mx-auto max-w-5xl">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#1C2118]">
            Pesan
        </h1>

        <p class="mt-1 text-sm text-[#6B7265]">
            Hubungi penjual dan tanyakan informasi mengenai ternak.
        </p>
    </div>

    {{-- Daftar percakapan --}}
    <div
        id="daftar-percakapan"
        data-updates-url="{{ route('buyer.chat.updates') }}"
        data-show-url="{{ route('buyer.chat.show', ['conversation' => '__ID__']) }}"
        class="overflow-hidden rounded-2xl border border-[#E4E4DC] bg-white"
    >

        {{-- Judul daftar --}}
        <div class="border-b border-[#E4E4DC] px-6 py-4">
            <h2 class="font-semibold text-[#1C2118]">
                Semua Percakapan
            </h2>
        </div>

        {{-- Isi daftar --}}
        <div id="isi-daftar-percakapan">

            @forelse ($percakapan as $conversation)

                <a
                    href="{{ route('buyer.chat.show', $conversation->id) }}"
                    class="flex items-center gap-4 border-b border-[#F0F0EA] px-6 py-5 transition hover:bg-[#F8FAF6]"
                >

                    {{-- Avatar toko --}}
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#E9F1E6] text-lg font-bold text-[#2E5B2A]">
                        {{ mb_strtoupper(mb_substr($conversation->store->name ?? 'T', 0, 1)) }}
                    </div>

                    {{-- Informasi percakapan --}}
                    <div class="min-w-0 flex-1">

                        <div class="flex items-center justify-between gap-3">

                            <h3 class="truncate font-semibold text-[#1C2118]">
                                {{ $conversation->store->name ?? 'Toko' }}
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

                                    @if ($conversation->latestMessage->sender_id === auth()->id())
                                        Anda:
                                    @endif

                                    {{ $conversation->latestMessage->message }}

                                @else
                                    Belum ada pesan.
                                @endif

                            </p>

                            @if ($conversation->unread_count > 0)
                                <span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#2E5B2A] px-1.5 text-xs font-bold text-white">
                                    {{ $conversation->unread_count }}
                                </span>
                            @endif

                        </div>

                    </div>

                </a>

            @empty

                {{-- Belum ada percakapan --}}
                <div class="px-6 py-16 text-center">

                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#E9F1E6]">
                        <x-ikon nama="chat" class="h-8 w-8 text-[#2E5B2A]" />
                    </div>

                    <h3 class="mt-4 font-semibold text-[#1C2118]">
                        Belum Ada Percakapan
                    </h3>

                    <p class="mx-auto mt-2 max-w-sm text-sm text-[#6B7265]">
                        Kamu belum memiliki percakapan dengan penjual.
                        Silakan pilih ternak di katalog untuk mulai menghubungi penjual.
                    </p>

                    <a
                        href="{{ route('buyer.katalog.index') }}"
                        class="mt-5 inline-flex items-center rounded-lg bg-[#2E5B2A] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1F421C]"
                    >
                        Lihat Katalog
                    </a>

                </div>

            @endforelse

        </div>
    </div>

</div>

{{-- AUTO UPDATE DAFTAR PERCAKAPAN --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const daftar = document.getElementById('daftar-percakapan');

    if (!daftar) return;

    const isiDaftar = document.getElementById('isi-daftar-percakapan');
    const updatesUrl = daftar.dataset.updatesUrl;
    const showUrl = daftar.dataset.showUrl;

    let sedangMemuat = false;

    function buatElemen(tag, className, text = '') {
        const elemen = document.createElement(tag);

        if (className) {
            elemen.className = className;
        }

        elemen.textContent = text;

        return elemen;
    }

    function tampilkanKosong() {
        isiDaftar.replaceChildren();

        const wrapper = buatElemen(
            'div',
            'px-6 py-16 text-center'
        );

        const iconWrapper = buatElemen(
            'div',
            'mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#E9F1E6]'
        );

        const icon = buatElemen(
            'span',
            'text-3xl text-[#2E5B2A]',
            '💬'
        );

        iconWrapper.appendChild(icon);

        const judul = buatElemen(
            'h3',
            'mt-4 font-semibold text-[#1C2118]',
            'Belum Ada Percakapan'
        );

        const deskripsi = buatElemen(
            'p',
            'mx-auto mt-2 max-w-sm text-sm text-[#6B7265]',
            'Kamu belum memiliki percakapan dengan penjual. Silakan pilih ternak di katalog untuk mulai menghubungi penjual.'
        );

        const tombol = buatElemen(
            'a',
            'mt-5 inline-flex items-center rounded-lg bg-[#2E5B2A] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1F421C]',
            'Lihat Katalog'
        );

        tombol.href = @json(route('buyer.katalog.index'));

        wrapper.append(
            iconWrapper,
            judul,
            deskripsi,
            tombol
        );

        isiDaftar.appendChild(wrapper);
    }

    function tampilkanPercakapan(data) {

        const percakapan = data.conversations ?? data.percakapan ?? [];

        isiDaftar.replaceChildren();

        if (!Array.isArray(percakapan) || percakapan.length === 0) {
            tampilkanKosong();
            return;
        }

        percakapan.forEach(item => {

            const id = item.id ?? item.conversation_id;

            const nama = item.name
                ?? item.store_name
                ?? item.store?.name
                ?? 'Toko';

            const avatar = item.avatar
                ?? nama.substring(0, 1).toUpperCase();

            const waktu = item.time
                ?? item.latest_message_time
                ?? '';

            const pesan = item.latest_message
                ?? item.latestMessage?.message
                ?? item.message
                ?? 'Belum ada pesan.';

            const pengirimSaya = item.sender_is_me
                ?? item.latestMessage?.sender_id === {{ auth()->id() }};

            const jumlahBelumDibaca = Number(
                item.unread_count ?? 0
            );

            const url = item.url
                ?? showUrl.replace('__ID__', id);

            // Baris percakapan
            const baris = document.createElement('a');

            baris.href = url;

            baris.className =
                'flex items-center gap-4 border-b border-[#F0F0EA] px-6 py-5 transition hover:bg-[#F8FAF6]';

            // Avatar
            const avatarWrapper = buatElemen(
                'div',
                'flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#E9F1E6] text-lg font-bold text-[#2E5B2A]',
                avatar
            );

            // Informasi percakapan
            const informasi = buatElemen(
                'div',
                'min-w-0 flex-1'
            );

            const bagianAtas = buatElemen(
                'div',
                'flex items-center justify-between gap-3'
            );

            const namaToko = buatElemen(
                'h3',
                'truncate font-semibold text-[#1C2118]',
                nama
            );

            const waktuPesan = buatElemen(
                'span',
                'shrink-0 text-xs text-[#9AA093]',
                waktu
            );

            bagianAtas.append(
                namaToko,
                waktuPesan
            );

            const bagianBawah = buatElemen(
                'div',
                'mt-1 flex items-center justify-between gap-3'
            );

            const preview = buatElemen(
                'p',
                'truncate text-sm text-[#6B7265]',
                (pengirimSaya ? 'Anda: ' : '') + pesan
            );

            bagianBawah.appendChild(preview);

            // Badge pesan belum dibaca
            if (jumlahBelumDibaca > 0) {

                const badge = buatElemen(
                    'span',
                    'flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#2E5B2A] px-1.5 text-xs font-bold text-white',
                    jumlahBelumDibaca
                );

                bagianBawah.appendChild(badge);
            }

            informasi.append(
                bagianAtas,
                bagianBawah
            );

            baris.append(
                avatarWrapper,
                informasi
            );

            isiDaftar.appendChild(baris);
        });
    }

    async function perbaruiPercakapan() {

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

            if (!response.ok) return;

            const data = await response.json();

            tampilkanPercakapan(data);

        } catch (error) {

            console.error(
                'Gagal memperbarui daftar percakapan:',
                error
            );

        } finally {

            sedangMemuat = false;

        }
    }

    // Perbarui setiap 3 detik
    setInterval(perbaruiPercakapan, 3000);

});
</script>
@endsection
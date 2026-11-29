@extends('layouts.buyer')

@section('title', 'Percakapan')

@section('content')
<div class="mx-auto flex max-w-5xl flex-col" style="height: calc(100vh - 12rem);">

    {{-- Header percakapan --}}
    <div class="flex items-center gap-4 rounded-t-2xl border border-[#E4E4DC] bg-white px-6 py-4">

        <a href="{{ route('buyer.chat.index') }}"
           class="text-[#6B7265] hover:text-[#2E5B2A]"
           aria-label="Kembali">
            ←
        </a>

        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-[#E9F1E6] font-bold text-[#2E5B2A]">
            {{ mb_strtoupper(mb_substr($conversation->store->name ?? 'T', 0, 1)) }}
        </div>

        <div>
            <h1 class="font-bold text-[#1C2118]">
                {{ $conversation->store->name ?? 'Toko' }}
            </h1>

            <p class="text-xs text-[#6B7265]">
                Percakapan dengan penjual
            </p>
        </div>

    </div>

    {{-- Riwayat pesan --}}
    <div
        id="daftar-pesan"
        data-messages-url="{{ route('buyer.chat.messages', $conversation->id) }}"
        data-last-id="{{ $pesan->max('id') ?? 0 }}"
        class="flex-1 space-y-4 overflow-y-auto border-x border-[#E4E4DC] bg-[#F6F6F2] p-6"
    >

        @forelse ($pesan as $item)

            @php
                $pesanSaya = (int) $item->sender_id === (int) auth()->id();
            @endphp

            <div
                data-message-id="{{ $item->id }}"
                class="flex {{ $pesanSaya ? 'justify-end' : 'justify-start' }}"
            >

                <div class="max-w-[75%]">

                    @if (!$pesanSaya)
                        <p class="mb-1 ml-1 text-xs font-semibold text-[#6B7265]">
                            {{ $item->sender->name ?? 'Pengguna' }}
                        </p>
                    @endif

                    <div class="rounded-2xl px-4 py-3 text-sm leading-relaxed
                        {{ $pesanSaya
                            ? 'rounded-br-sm bg-[#2E5B2A] text-white'
                            : 'rounded-bl-sm border border-[#E4E4DC] bg-white text-[#1C2118]' }}">

                        {{ $item->message }}

                    </div>

                    <div class="mt-1 flex items-center justify-end gap-2">

                        <p class="text-[0.65rem] text-[#9AA093]">
                            {{ $item->created_at->format('H:i') }}
                        </p>

                        @if ($pesanSaya && $item->read_at)
                            <span
                                data-read-status
                                class="text-[0.65rem] font-medium text-[#2E5B2A]"
                            >
                                Terlihat
                            </span>
                        @endif

                    </div>

                </div>

            </div>

        @empty

            <div data-empty-state class="flex h-full items-center justify-center text-center">
                <div>
                    <p class="font-semibold text-[#1C2118]">
                        Belum ada pesan
                    </p>

                    <p class="mt-1 text-sm text-[#6B7265]">
                        Mulai percakapan dengan penjual sekarang.
                    </p>
                </div>
            </div>

        @endforelse

    </div>

    {{-- Form kirim pesan --}}
    <form
        method="POST"
        action="{{ route('buyer.chat.send', $conversation->id) }}"
        class="flex items-end gap-3 rounded-b-2xl border border-[#E4E4DC] bg-white p-4"
    >

        @csrf

        <div class="flex-1">
            <textarea
                name="message"
                rows="1"
                maxlength="2000"
                required
                placeholder="Tulis pesan..."
                class="max-h-32 min-h-11 w-full resize-y rounded-xl border border-[#E4E4DC] bg-[#F8F9F6] px-4 py-3 text-sm outline-none focus:border-[#2E5B2A] focus:ring-2 focus:ring-[#2E5B2A]/20"
            >{{ old('message') }}</textarea>

            @error('message')
                <p class="mt-1 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <button
            type="submit"
            class="flex h-11 shrink-0 items-center justify-center rounded-xl bg-[#2E5B2A] px-5 text-sm font-semibold text-white transition hover:bg-[#1F421C]"
        >
            Kirim
        </button>

    </form>

</div>

{{-- AUTO UPDATE PESAN DAN STATUS TERBACA --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const daftarPesan = document.getElementById('daftar-pesan');

    if (!daftarPesan) return;

    let lastId = Number(daftarPesan.dataset.lastId || 0);

    const url = daftarPesan.dataset.messagesUrl;

    let sedangMemuat = false;

    // Scroll ke pesan paling bawah.
    daftarPesan.scrollTop = daftarPesan.scrollHeight;

    // Memperbarui status pesan yang sudah dibaca.
    function perbaruiStatusTerlihat(readIds) {

        if (!Array.isArray(readIds)) return;

        readIds.forEach(id => {

            const pesan = daftarPesan.querySelector(
                `[data-message-id="${id}"]`
            );

            if (!pesan) return;

            if (pesan.querySelector('[data-read-status]')) return;

            const informasi = pesan.querySelector('.max-w-\\[75\\%\\]');

            if (!informasi) return;

            let bagianBawah = informasi.querySelector(
                '[data-message-footer]'
            );

            if (!bagianBawah) {

                bagianBawah = document.createElement('div');

                bagianBawah.dataset.messageFooter = '';

                bagianBawah.className =
                    'mt-1 flex items-center justify-end gap-2';

                const waktu = informasi.querySelector('p');

                if (waktu) {
                    bagianBawah.appendChild(waktu);
                }

                informasi.appendChild(bagianBawah);
            }

            const terlihat = document.createElement('span');

            terlihat.dataset.readStatus = '';

            terlihat.className =
                'text-[0.65rem] font-medium text-[#2E5B2A]';

            terlihat.textContent = 'Terlihat';

            bagianBawah.appendChild(terlihat);

        });
    }

    // Mengambil pesan baru dari server.
    async function ambilPesanBaru() {

        if (document.hidden || sedangMemuat) return;

        sedangMemuat = true;

        try {

            const response = await fetch(
                `${url}?after_id=${lastId}`,
                {
                    method: 'GET',

                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },

                    credentials: 'same-origin'
                }
            );

            if (!response.ok) return;

            const data = await response.json();

            // Perbarui tanda Terlihat meskipun tidak ada pesan baru.
            perbaruiStatusTerlihat(data.read_ids);

            const pesanBaru = data.messages ?? [];

            if (!pesanBaru.length) return;

            const dekatBawah =
                daftarPesan.scrollHeight -
                daftarPesan.scrollTop -
                daftarPesan.clientHeight < 120;

            // Hilangkan tampilan pesan kosong.
            const kosong = daftarPesan.querySelector(
                '[data-empty-state]'
            );

            if (kosong) kosong.remove();

            pesanBaru.forEach(item => {

                // Hindari pesan ganda.
                if (daftarPesan.querySelector(
                    `[data-message-id="${item.id}"]`
                )) {
                    return;
                }

                const baris = document.createElement('div');

                baris.dataset.messageId = item.id;

                baris.className = `flex ${
                    item.is_mine
                        ? 'justify-end'
                        : 'justify-start'
                }`;

                const isi = document.createElement('div');

                isi.className = 'max-w-[75%]';

                // Nama pengirim.
                if (!item.is_mine) {

                    const nama = document.createElement('p');

                    nama.className =
                        'mb-1 ml-1 text-xs font-semibold text-[#6B7265]';

                    nama.textContent = item.sender_name;

                    isi.appendChild(nama);
                }

                // Bubble pesan.
                const bubble = document.createElement('div');

                bubble.className = item.is_mine
                    ? 'rounded-2xl rounded-br-sm bg-[#2E5B2A] px-4 py-3 text-sm leading-relaxed text-white'
                    : 'rounded-2xl rounded-bl-sm border border-[#E4E4DC] bg-white px-4 py-3 text-sm leading-relaxed text-[#1C2118]';

                bubble.textContent = item.message;

                // Waktu dan status.
                const bagianBawah = document.createElement('div');

                bagianBawah.dataset.messageFooter = '';

                bagianBawah.className =
                    'mt-1 flex items-center justify-end gap-2';

                const waktu = document.createElement('p');

                waktu.className =
                    'text-[0.65rem] text-[#9AA093]';

                waktu.textContent = item.time;

                bagianBawah.appendChild(waktu);

                if (item.is_mine && item.is_read) {

                    const terlihat = document.createElement('span');

                    terlihat.dataset.readStatus = '';

                    terlihat.className =
                        'text-[0.65rem] font-medium text-[#2E5B2A]';

                    terlihat.textContent = 'Terlihat';

                    bagianBawah.appendChild(terlihat);
                }

                isi.append(
                    bubble,
                    bagianBawah
                );

                baris.appendChild(isi);

                daftarPesan.appendChild(baris);

                lastId = Math.max(
                    lastId,
                    Number(item.id)
                );

            });

            if (dekatBawah) {
                daftarPesan.scrollTop = daftarPesan.scrollHeight;
            }

        } catch (error) {

            console.error(
                'Gagal mengambil pesan:',
                error
            );

        } finally {

            sedangMemuat = false;

        }
    }

    // Perbarui setiap 3 detik.
    setInterval(ambilPesanBaru, 3000);

});
</script>
@endsection
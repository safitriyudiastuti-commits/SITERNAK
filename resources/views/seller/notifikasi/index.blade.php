@extends('layouts.seller')

@section('title', 'Notifikasi')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-[#2d5a27]">Akun toko</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Notifikasi</h1>
            <p class="mt-1 text-sm text-gray-500">Pembaruan pesanan, pembayaran, ulasan, dan saldo toko Anda.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('seller.notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-[#2d5a27] px-4 py-2 text-sm font-semibold text-[#2d5a27] hover:bg-green-50">Tandai semua dibaca</button>
            </form>
        @endif
    </header>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-label="Daftar notifikasi">
        <div class="divide-y divide-gray-100">
            @forelse ($notifications as $notification)
                <form method="POST" action="{{ route('seller.notifikasi.baca', $notification->id) }}">
                    @csrf
                    <button type="submit" class="flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-[#f7f8f5]">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notification->read_at === null ? 'bg-[#2d5a27]' : 'bg-transparent' }}" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm {{ $notification->read_at === null ? 'font-bold text-gray-900' : 'font-medium text-gray-800' }}">{{ $notification->data['judul'] ?? 'Notifikasi' }}</span>
                            @if (! empty($notification->data['pesan']))
                                <span class="mt-1 block text-sm text-gray-600">{{ $notification->data['pesan'] }}</span>
                            @endif
                            <time class="mt-2 block text-xs text-gray-400" datetime="{{ $notification->created_at?->toISOString() }}">{{ $notification->created_at?->locale('id')->diffForHumans() }}</time>
                        </span>
                        <span class="sr-only">Buka notifikasi</span>
                    </button>
                </form>
            @empty
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-50 text-[#2d5a27]" aria-hidden="true">♧</span>
                    <h2 class="mt-4 font-semibold text-gray-900">Belum ada notifikasi</h2>
                    <p class="mt-1 text-sm text-gray-500">Notifikasi toko akan muncul di halaman ini.</p>
                </div>
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <div class="border-t border-gray-100 px-5 py-3">{{ $notifications->links() }}</div>
        @endif
    </section>
</div>
@endsection

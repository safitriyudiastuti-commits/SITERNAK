@extends('layouts.seller')

@section('title', 'Performa Toko')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-[#2d5a27]">Kinerja toko</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Performa Toko</h1>
            <p class="mt-1 text-sm text-gray-500">Ringkasan pesanan dan produk {{ $store->name }}.</p>
        </div>
        <form method="GET" action="{{ route('seller.performa.index') }}" class="flex items-center gap-2">
            <label for="periode" class="text-sm text-gray-600">Periode</label>
            <select id="periode" name="periode" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-[#2d5a27] focus:ring-[#2d5a27]">
                <option value="30" @selected($period === '30')>30 hari terakhir</option>
                <option value="90" @selected($period === '90')>90 hari terakhir</option>
                <option value="semua" @selected($period === 'semua')>Semua waktu</option>
            </select>
        </form>
    </div>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Total pesanan</p><p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($totalOrders) }}</p></div>
        @foreach ([['Selesai', $completedOrders, $completedPercent], ['Ditolak', $rejectedOrders, $rejectedPercent], ['Dibatalkan', $cancelledOrders, $cancelledPercent]] as [$label, $count, $percent])
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-[#2d5a27]">{{ number_format($percent, 1, ',', '.') }}%</p><p class="mt-1 text-sm text-gray-500">{{ number_format($count) }} pesanan</p></div>
        @endforeach
    </section>

    <section class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
            <p class="text-sm text-gray-500">Rata-rata rating</p>
            <p class="mt-2 text-3xl font-bold text-[#2d5a27]">{{ number_format($averageRating, 1, ',', '.') }} <span class="text-amber-500">★</span></p>
            <p class="mt-1 text-sm text-gray-500">{{ number_format($reviewCount) }} ulasan</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="font-semibold text-gray-900">5 produk terlaris</h2>
            @forelse ($bestSellingProducts as $index => $product)
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 py-3 last:border-0">
                    <div class="flex min-w-0 items-center gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-50 text-sm font-semibold text-[#2d5a27]">{{ $index + 1 }}</span><div class="min-w-0"><p class="truncate text-sm font-medium text-gray-800">{{ $product->nama_item }}</p><p class="text-xs text-gray-500">{{ number_format((float) $product->total_terjual, 2, ',', '.') }} terjual</p></div></div>
                    <p class="shrink-0 text-sm font-semibold text-gray-800">Rp{{ number_format((float) $product->omzet, 0, ',', '.') }}</p>
                </div>
            @empty
                <p class="mt-4 rounded-lg bg-gray-50 p-4 text-sm text-gray-500">Belum ada produk dari pesanan yang selesai pada periode ini.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

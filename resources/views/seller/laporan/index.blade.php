@extends('layouts.seller')

@section('title', 'Laporan Keuangan')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-[#2d5a27]">Keuangan toko</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Laporan Keuangan</h1>
            <p class="mt-1 text-sm text-gray-500">
                Ringkasan pendapatan dan penarikan bulan
                {{ $month->locale('id')->translatedFormat('F Y') }}.
            </p>
        </div>

        <form method="GET" action="{{ route('seller.laporan.index') }}" class="flex flex-wrap items-center gap-2">
            <label for="bulan" class="text-sm text-gray-600">Bulan</label>
            <input
                id="bulan"
                type="month"
                name="bulan"
                max="{{ now()->format('Y-m') }}"
                value="{{ $month->format('Y-m') }}"
                class="rounded-lg border-gray-300 text-sm focus:border-[#2d5a27] focus:ring-[#2d5a27]"
            >
            <button class="rounded-lg bg-[#2d5a27] px-3 py-2 text-sm font-semibold text-white">
                Tampilkan
            </button>
        </form>
    </div>

    <div class="flex flex-wrap gap-3">
        <a
            href="{{ route('seller.laporan.excel', ['bulan' => $month->format('Y-m')]) }}"
            class="rounded-lg border border-[#2d5a27] bg-white px-4 py-2 text-sm font-semibold text-[#2d5a27]"
        >
            Unduh Excel (.xlsx)
        </a>

        <a
            href="{{ route('seller.laporan.pdf', ['bulan' => $month->format('Y-m')]) }}"
            class="rounded-lg bg-[#2d5a27] px-4 py-2 text-sm font-semibold text-white"
        >
            Unduh PDF
        </a>
    </div>

    <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800">
        Biaya layanan platform sebesar <strong>Rp2.500 per transaksi</strong>
        dibayar oleh pembeli dan tidak dipotong dari pendapatan peternak.
        Ongkos kirim menjadi hak peternak.
    </div>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['Pendapatan peternak', $summary['gross']],
            ['Biaya layanan platform', $summary['fee']],
            ['Pendapatan bersih peternak', $summary['net']],
            ['Pesanan selesai', $summary['count']],
            ['Total penarikan', $withdrawalTotal]
        ] as [$label, $value])
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="mt-2 text-xl font-bold text-[#2d5a27]">
                    {{ $label === 'Pesanan selesai'
                        ? number_format($value)
                        : 'Rp'.number_format($value, 0, ',', '.') }}
                </p>
            </div>
        @endforeach
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Rincian pesanan selesai</h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-3 pr-4">Tanggal selesai</th>
                        <th class="py-3 pr-4">Nomor pesanan</th>
                        <th class="py-3 pr-4">Item</th>
                        <th class="py-3 pr-4">Pendapatan peternak</th>
                        <th class="py-3 pr-4">Biaya layanan</th>
                        <th class="py-3">Pendapatan bersih</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="py-3 pr-4 text-gray-600">
                                {{ $order->completed_at->locale('id')->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-3 pr-4 font-medium">{{ $order->nomor_order }}</td>
                            <td class="py-3 pr-4">{{ $order->nama_item }}</td>
                            <td class="py-3 pr-4">
                                Rp{{ number_format($order->gross, 0, ',', '.') }}
                            </td>
                            <td class="py-3 pr-4">
                                Rp{{ number_format($order->fee, 0, ',', '.') }}
                            </td>
                            <td class="py-3 font-semibold">
                                Rp{{ number_format($order->net, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-gray-500">
                                Belum ada pesanan selesai bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-900">Penarikan bulan ini</h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[600px] text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-3 pr-4">Tanggal</th>
                        <th class="py-3 pr-4">Metode / tujuan</th>
                        <th class="py-3 pr-4">Status</th>
                        <th class="py-3">Jumlah</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($withdrawals as $withdrawal)
                        <tr>
                            <td class="py-3 pr-4 text-gray-600">
                                {{ $withdrawal->created_at->locale('id')->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-3 pr-4">
                                {{ ucfirst($withdrawal->metode) }} ·
                                {{ $withdrawal->nama_bank }} ·
                                {{ $withdrawal->nomor_rekening }}
                            </td>
                            <td class="py-3 pr-4">{{ ucfirst($withdrawal->status) }}</td>
                            <td class="py-3 font-semibold">
                                Rp{{ number_format($withdrawal->jumlah, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-gray-500">
                                Belum ada penarikan bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
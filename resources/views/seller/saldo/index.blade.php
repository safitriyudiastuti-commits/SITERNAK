@extends('layouts.seller')

@section('title', 'Saldo Penjual')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div><p class="text-sm font-medium text-[#2d5a27]">Keuangan toko</p><h1 class="mt-1 text-2xl font-bold text-gray-900">Saldo Penjual</h1><p class="mt-1 text-sm text-gray-500">Kelola saldo dan permintaan penarikan untuk {{ $store->name }}.</p></div>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl bg-[#2d5a27] p-5 text-white shadow-sm"><p class="text-sm text-white/80">Saldo tersedia</p><p class="mt-2 text-2xl font-bold">Rp{{ number_format($availableBalance, 0, ',', '.') }}</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Total pendapatan bersih</p><p class="mt-2 text-2xl font-bold text-gray-900">Rp{{ number_format($lifetime['net'], 0, ',', '.') }}</p><p class="mt-1 text-xs text-gray-500">Pesanan COD tidak masuk saldo yang dapat ditarik karena dibayar langsung ke peternak.</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Total sudah ditarik</p><p class="mt-2 text-2xl font-bold text-gray-900">Rp{{ number_format($paidOut, 0, ',', '.') }}</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">Penarikan dalam proses</p><p class="mt-2 text-2xl font-bold text-amber-700">Rp{{ number_format($processing, 0, ',', '.') }}</p></div>
    </section>
    <section class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
            <h2 class="text-lg font-semibold text-gray-900">Tarik dana</h2><p class="mt-1 text-sm text-gray-500">Minimum penarikan Rp50.000.</p>
            <form method="POST" action="{{ route('seller.saldo.tarik') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="jumlah" class="block text-sm font-medium text-gray-700">Jumlah (Rp)</label>
                    <input id="jumlah" name="jumlah" type="number" min="50000" max="{{ $availableBalance }}" step="1" value="{{ old('jumlah') }}" placeholder="50000" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 focus:border-[#2d5a27] focus:outline-none focus:ring-2 focus:ring-[#2d5a27]/10">
                    @error('jumlah')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="metode" class="block text-sm font-medium text-gray-700">Metode</label>
                    <select id="metode" name="metode" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 focus:border-[#2d5a27] focus:outline-none focus:ring-2 focus:ring-[#2d5a27]/10"><option value="bank" @selected(old('metode', 'bank') === 'bank')>Transfer bank</option><option value="ewallet" @selected(old('metode') === 'ewallet')>E-wallet</option></select>
                    @error('metode')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="nama_bank" class="block text-sm font-medium text-gray-700">Nama bank / e-wallet</label>
                    <input id="nama_bank" name="nama_bank" value="{{ old('nama_bank') }}" placeholder="BCA / DANA" required maxlength="100" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 focus:border-[#2d5a27] focus:outline-none focus:ring-2 focus:ring-[#2d5a27]/10">
                    @error('nama_bank')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="nomor_rekening" class="block text-sm font-medium text-gray-700">Nomor rekening / akun</label>
                    <input id="nomor_rekening" name="nomor_rekening" inputmode="numeric" pattern="[0-9]{5,30}" value="{{ old('nomor_rekening') }}" placeholder="1234567890" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 focus:border-[#2d5a27] focus:outline-none focus:ring-2 focus:ring-[#2d5a27]/10">
                    @error('nomor_rekening')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="atas_nama" class="block text-sm font-medium text-gray-700">Atas nama</label>
                    <input id="atas_nama" name="atas_nama" value="{{ old('atas_nama') }}" placeholder="Nama sesuai rekening" required maxlength="150" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 focus:border-[#2d5a27] focus:outline-none focus:ring-2 focus:ring-[#2d5a27]/10">
                    @error('atas_nama')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-[#2d5a27] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#23491f]">Ajukan penarikan</button>
            </form>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-lg font-semibold text-gray-900">Riwayat penarikan</h2>
            <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[650px] text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500"><tr><th class="py-3 pr-4">Tanggal</th><th class="py-3 pr-4">Tujuan</th><th class="py-3 pr-4">Jumlah</th><th class="py-3">Status</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($withdrawals as $withdrawal)
                    @php($badge = ['menunggu' => 'bg-amber-50 text-amber-700', 'diproses' => 'bg-blue-50 text-blue-700', 'selesai' => 'bg-green-50 text-green-700', 'ditolak' => 'bg-red-50 text-red-700'][$withdrawal->status] ?? 'bg-gray-100 text-gray-700')
                    <tr><td class="py-3 pr-4 text-gray-600">{{ $withdrawal->created_at->locale('id')->translatedFormat('d M Y') }}</td><td class="py-3 pr-4"><span class="font-medium text-gray-800">{{ $withdrawal->nama_bank }}</span><span class="block text-xs text-gray-500">{{ $withdrawal->nomor_rekening }} · {{ $withdrawal->atas_nama }}</span></td><td class="py-3 pr-4 font-semibold">Rp{{ number_format($withdrawal->jumlah, 0, ',', '.') }}</td><td class="py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge }}">{{ ucfirst($withdrawal->status) }}</span>@if ($withdrawal->catatan_admin)<span class="mt-1 block max-w-48 text-xs text-gray-500">{{ $withdrawal->catatan_admin }}</span>@endif</td></tr>
                @empty<tr><td colspan="4" class="py-10 text-center text-gray-500">Belum ada riwayat penarikan.</td></tr>@endforelse
                </tbody>
            </table></div>
            <div class="mt-4">{{ $withdrawals->links() }}</div>
        </div>
    </section>
</div>
@endsection

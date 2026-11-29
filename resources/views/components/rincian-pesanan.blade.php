@props(['order'])

{{-- Daftar barang dalam satu pesanan. Pesanan lama (tanpa rincian) tidak menampilkan apa-apa. --}}
@php $rincian = $order->items; @endphp

@if ($rincian->isNotEmpty())
    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <p class="border-b border-slate-100 bg-slate-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
            Rincian barang ({{ $rincian->count() }})
        </p>
        <ul class="divide-y divide-slate-100">
            @foreach ($rincian as $b)
                <li class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-slate-800">{{ $b->nama_item }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ rtrim(rtrim(number_format((float) $b->jumlah, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
                            × Rp{{ number_format((float) $b->harga_satuan, 0, ',', '.') }}
                        </p>
                    </div>
                    <p class="shrink-0 font-semibold text-slate-800">Rp{{ number_format((float) $b->subtotal, 0, ',', '.') }}</p>
                </li>
            @endforeach
        </ul>
        <p class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-4 py-3 text-sm">
            <span class="text-slate-500">Total pesanan</span>
            <span class="font-bold text-slate-800">Rp{{ number_format((float) $order->total_harga, 0, ',', '.') }}</span>
        </p>
    </div>
@endif

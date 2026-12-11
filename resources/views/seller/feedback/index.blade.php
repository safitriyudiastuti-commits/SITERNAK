@extends('layouts.seller')

@section('title', 'Feedback')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div>
        <p class="text-sm font-medium text-[#2d5a27]">Kinerja toko</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Feedback Pembeli</h1>
        <p class="mt-1 text-sm text-gray-500">Masukan pembeli untuk {{ $store->name }}.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ([['Total feedback', $totalFeedback], ['Sudah dibalas', $repliedFeedback], ['Rating 3 ke bawah', $lowRatingFeedback]] as [$label, $value])
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold text-[#2d5a27]">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('seller.feedback.index') }}" class="rounded-full px-4 py-2 text-sm {{ $rating === null ? 'bg-[#2d5a27] text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200' }}">Semua ({{ $totalFeedback }})</a>
        @foreach (range(5, 1) as $score)
            <a href="{{ route('seller.feedback.index', ['rating' => $score]) }}" class="rounded-full px-4 py-2 text-sm {{ $rating === $score ? 'bg-[#2d5a27] text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200' }}">{{ $score }} bintang ({{ $ratingCounts[$score] ?? 0 }})</a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse ($reviews as $review)
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-gray-900">{{ $review->buyer?->name ?? 'Pembeli' }}</h2>
                        <p class="mt-1 text-sm text-amber-500" aria-label="Rating {{ $review->rating }} dari 5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }} <span class="text-gray-500">{{ $review->rating }}/5</span></p>
                    </div>
                    <time class="text-sm text-gray-500" datetime="{{ $review->created_at?->toISOString() }}">{{ $review->created_at?->locale('id')->diffForHumans() }}</time>
                </div>
                <div class="mt-4 rounded-lg bg-gray-50 p-4 text-sm text-gray-700">
                    <p class="font-medium">Pesanan {{ $review->order?->nomor_order ?? '-' }}</p>
                    <p class="mt-1 text-gray-500">{{ $review->order?->items->pluck('nama_item')->filter()->join(', ') ?: ($review->order?->nama_item ?? 'Item pesanan') }}</p>
                    <p class="mt-3 whitespace-pre-line">{{ $review->komentar }}</p>
                </div>
                @if ($review->balasan)
                    <div class="mt-4 border-l-4 border-[#2d5a27] pl-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[#2d5a27]">Balasan peternak</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $review->balasan }}</p>
                    </div>
                @else
                    <a href="{{ route('seller.penilaian.index', ['tab' => 'belum_dibalas']) }}" class="mt-4 inline-flex text-sm font-semibold text-[#2d5a27] hover:underline">Balas di halaman Penilaian →</a>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-50 text-xl text-[#2d5a27]">♡</div>
                <h2 class="mt-4 font-semibold text-gray-900">Belum ada feedback</h2>
                <p class="mt-1 text-sm text-gray-500">Feedback dengan komentar akan muncul di sini.</p>
            </div>
        @endforelse
    </div>
    <div>{{ $reviews->links() }}</div>
</div>
@endsection

@extends('layouts.auth')

@section('title', 'Lupa Sandi · SITERNAK')

@section('content')
@php
    $input = 'h-11 w-full rounded-lg border border-[#E4E4DC] bg-white px-3.5 text-sm text-[#1C2118] placeholder:text-[#9AA093] outline-none focus:border-[#2E5B2A] focus:ring-2 focus:ring-[#D5E4CF]';
@endphp

<h1 class="text-[28px] font-bold leading-tight text-[#1C2118]">
    Lupa kata sandi?
</h1>

<p class="mt-1 text-[15px] text-[#8A9082]">
    Masukkan email yang terdaftar untuk menerima link reset kata sandi.
</p>

@if (session('success'))
    <div class="mt-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('success') }}
    </div>
@endif

@if (session('status'))
    <div class="mt-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
        {{ session('status') }}
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="mt-8">
    @csrf

    <div>
        <label for="email" class="mb-1.5 block text-[13px] font-semibold text-[#1C2118]">
            Alamat Email <span class="ml-1 text-[#D92D20]">*</span>
        </label>

        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email') }}"
            required
            autofocus
            placeholder="nama@email.com"
            class="{{ $input }}"
        >

        @error('email')
            <p class="mt-1.5 text-sm text-[#B42318]">{{ $message }}</p>
        @enderror
    </div>

    <button
        type="submit"
        class="mt-6 h-12 w-full rounded-lg bg-[#2E5B2A] text-sm font-semibold text-white transition hover:bg-[#1F421C]"
    >
        Kirim Link Reset Password
    </button>

    <p class="mt-5 text-center">
        <a href="{{ route('login') }}" class="text-[13px] font-semibold text-[#2E5B2A] hover:underline">
            Kembali ke halaman masuk
        </a>
    </p>
</form>
@endsection
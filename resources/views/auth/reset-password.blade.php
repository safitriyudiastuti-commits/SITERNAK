@extends('layouts.auth')

@section('title', 'Reset Password · SITERNAK')

@section('content')
@php
    $input = 'h-11 w-full rounded-lg border border-[#E4E4DC] bg-white px-3.5 text-sm text-[#1C2118] placeholder:text-[#9AA093] outline-none focus:border-[#2E5B2A] focus:ring-2 focus:ring-[#D5E4CF]';
@endphp

<h1 class="text-[28px] font-bold leading-tight text-[#1C2118]">
    Buat kata sandi baru
</h1>

<p class="mt-1 text-[15px] text-[#8A9082]">
    Masukkan kata sandi baru untuk akun SITERNAK kamu.
</p>

<form method="POST" action="{{ route('password.update') }}" class="mt-8">
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <div class="space-y-4">
        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-semibold text-[#1C2118]">
                Alamat Email
            </label>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $email) }}"
                required
                class="{{ $input }}"
            >

            @error('email')
                <p class="mt-1.5 text-sm text-[#B42318]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-[13px] font-semibold text-[#1C2118]">
                Kata Sandi Baru
            </label>

            <input
                id="password"
                name="password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                class="{{ $input }}"
            >

            @error('password')
                <p class="mt-1.5 text-sm text-[#B42318]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-[13px] font-semibold text-[#1C2118]">
                Konfirmasi Kata Sandi Baru
            </label>

            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Ulangi kata sandi baru"
                class="{{ $input }}"
            >
        </div>
    </div>

    <button
        type="submit"
        class="mt-6 h-12 w-full rounded-lg bg-[#2E5B2A] text-sm font-semibold text-white transition hover:bg-[#1F421C]"
    >
        Simpan Kata Sandi Baru
    </button>
</form>
@endsection
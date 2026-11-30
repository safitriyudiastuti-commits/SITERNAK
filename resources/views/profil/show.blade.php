@extends(auth()->user()->role === 'peternak' ? 'layouts.seller' : 'layouts.buyer')

@section('title', 'Profil Saya')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Profil Saya</h1>
        <p class="mt-1 text-sm text-gray-500">
            Kelola informasi pribadi dan keamanan akun SITERNAK Anda.
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Informasi akun --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-5">
            <h2 class="text-lg font-semibold text-gray-800">Informasi Akun</h2>
            <p class="mt-1 text-sm text-gray-500">
                Informasi dasar akun SITERNAK Anda.
            </p>
        </div>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-2xl font-bold text-green-700">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>

            <div>
                <h3 class="text-lg font-semibold text-gray-800">
                    {{ $user->name }}
                </h3>

                <p class="text-sm text-gray-500">
                    {{ $user->email }}
                </p>

                <span class="mt-2 inline-block rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                    {{ ucfirst($user->role) }}
                </span>
            </div>
        </div>
    </div>

    {{-- Form informasi pribadi --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-gray-800">Informasi Pribadi</h2>
            <p class="mt-1 text-sm text-gray-500">
                Perbarui informasi pribadi Anda melalui formulir berikut.
            </p>
        </div>

        <form action="{{ route('profil.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Nama --}}
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-gray-700">
                        Nama Lengkap
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        maxlength="100"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nomor HP --}}
                <div>
                    <label for="no_hp" class="mb-2 block text-sm font-medium text-gray-700">
                        Nomor HP / WhatsApp
                    </label>

                    <input
                        type="text"
                        id="no_hp"
                        name="no_hp"
                        value="{{ old('no_hp', $user->no_hp) }}"
                        required
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('no_hp')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kota --}}
                <div>
                    <label for="kota_kabupaten" class="mb-2 block text-sm font-medium text-gray-700">
                        Kota / Kabupaten
                    </label>

                    <input
                        type="text"
                        id="kota_kabupaten"
                        name="kota_kabupaten"
                        value="{{ old('kota_kabupaten', $user->kota_kabupaten) }}"
                        required
                        maxlength="100"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('kota_kabupaten')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Provinsi --}}
                <div>
                    <label for="provinsi" class="mb-2 block text-sm font-medium text-gray-700">
                        Provinsi
                    </label>

                    <input
                        type="text"
                        id="provinsi"
                        name="provinsi"
                        value="{{ old('provinsi', $user->provinsi) }}"
                        maxlength="100"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('provinsi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Alamat --}}
                <div class="md:col-span-2">
                    <label for="alamat" class="mb-2 block text-sm font-medium text-gray-700">
                        Alamat Lengkap
                    </label>

                    <textarea
                        id="alamat"
                        name="alamat"
                        rows="3"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >{{ old('alamat', $user->alamat) }}</textarea>

                    @error('alamat')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    type="submit"
                    class="rounded-xl bg-green-700 px-6 py-3 text-sm font-semibold text-white transition hover:bg-green-800"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    {{-- Form ganti password --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-gray-800">Keamanan Akun</h2>
            <p class="mt-1 text-sm text-gray-500">
                Ganti password untuk menjaga keamanan akun Anda.
            </p>
        </div>

        <form action="{{ route('profil.password.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Password lama --}}
                <div class="md:col-span-2">
                    <label for="current_password" class="mb-2 block text-sm font-medium text-gray-700">
                        Password Saat Ini
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('current_password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password baru --}}
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
                        Password Baru
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >

                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Konfirmasi password --}}
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-medium text-gray-700">
                        Konfirmasi Password Baru
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm outline-none focus:border-green-600 focus:ring-2 focus:ring-green-100"
                    >
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    type="submit"
                    class="rounded-xl border border-green-700 px-6 py-3 text-sm font-semibold text-green-700 transition hover:bg-green-50"
                >
                    Perbarui Password
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
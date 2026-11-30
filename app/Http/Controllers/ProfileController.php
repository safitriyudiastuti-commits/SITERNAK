<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil pengguna.
     */
    public function show(): View
    {
        return view('profil.show', [
            'user' => auth()->user(),
        ]);
    }

    /**
     * Memperbarui informasi pribadi pengguna.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Normalisasi nomor HP sebelum validasi.
        $request->merge([
            'no_hp' => RegisterRequest::normalisasiHp(
                (string) $request->input('no_hp')
            ),
        ]);

        // Validasi informasi pribadi.
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'no_hp' => [
                'required',
                'regex:/^0[0-9]{8,13}$/',
                Rule::unique('users', 'no_hp')->ignore($user->id),
            ],

            'alamat' => [
                'required',
                'string',
                'max:255',
            ],

            'kota_kabupaten' => [
                'required',
                'string',
                'max:100',
            ],

            'provinsi' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        // Rapikan email.
        $data['email'] = mb_strtolower(trim($data['email']));

        // Simpan perubahan profil.
        $user->forceFill($data)->save();

        return back()->with(
            'success',
            'Profil berhasil diperbarui.'
        );
    }

    /**
     * Memperbarui password pengguna.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        // Validasi password lama dan password baru.
        $data = $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],

            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ]);

        // Simpan password baru.
        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with(
            'success',
            'Password berhasil diperbarui.'
        );
    }
}
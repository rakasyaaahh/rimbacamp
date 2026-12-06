<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    // Tampilkan halaman pengaturan akun & profil milik pelanggan yang sedang login
    public function edit(Request $request): View
    {
        return view('pelanggan.profil', [
            'pengguna' => $request->user(),
        ]);
    }

    // Perbarui informasi pribadi & NIK pelanggan (anti-IDOR & anti-mass assignment)
    public function update(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        $dataValid = $request->validateWithBag('updateProfile', [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'nik' => [
                'nullable',
                'digits:16',
                Rule::unique('users', 'nik')->ignore($pengguna->id),
            ],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 255 karakter.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka dan simbol telepon yang valid.',
            'nik.digits' => 'NIK wajib terdiri dari tepat 16 digit angka sesuai KTP.',
            'nik.unique' => 'NIK tersebut sudah digunakan oleh akun lain.',
        ]);

        // Simpan hanya field yang diizinkan (jangan pernah terima peran / email / email_verified_at)
        $pengguna->update([
            'nama_lengkap' => trim($dataValid['nama_lengkap']),
            'no_hp' => filled($dataValid['no_hp'] ?? null) ? trim((string) $dataValid['no_hp']) : null,
            'nik' => filled($dataValid['nik'] ?? null) ? trim((string) $dataValid['nik']) : null,
        ]);

        return redirect()->route('pelanggan.profil.edit')
            ->with('sukses_profil', 'Informasi pribadi dan identitas Anda berhasil disimpan.');
    }

    // Perbarui kata sandi pelanggan secara terpisah dengan verifikasi kata sandi saat ini
    public function updatePassword(Request $request): RedirectResponse
    {
        $pengguna = $request->user();

        $dataValid = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini yang Anda masukkan tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $pengguna->update([
            'password' => Hash::make($dataValid['password']),
        ]);

        $request->session()->regenerate();

        return redirect()->route('pelanggan.profil.edit')
            ->with('sukses_password', 'Kata sandi akun Anda berhasil diperbarui.');
    }
}

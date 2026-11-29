<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaPenggunaController extends Controller
{
    // Tampilkan daftar akun internal dan daftar pelanggan secara terpisah
    public function indeks(): View
    {
        $daftarStaf = User::whereIn('peran', ['admin', 'petugas'])
            ->orderByRaw("CASE peran WHEN 'admin' THEN 1 ELSE 2 END")
            ->orderBy('nama_lengkap')
            ->get();

        $daftarPelanggan = User::withCount('penyewaan')
            ->where('peran', 'pelanggan')
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.pengguna.index', compact('daftarStaf', 'daftarPelanggan'));
    }

    // Simpan akun pengguna baru
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'peran' => ['required', Rule::in(['admin', 'petugas', 'pelanggan'])],
            'nik' => ['nullable', 'digits:16', 'unique:users,nik'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'email' => strtolower($dataValid['email']),
            'no_hp' => $dataValid['no_hp'] ?? null,
            'peran' => $dataValid['peran'],
            'nik' => $dataValid['nik'] ?: null,
            'password' => Hash::make($dataValid['password']),
        ]);

        return redirect()->route('admin.pengguna.index')->with('sukses', 'Akun pengguna baru berhasil ditambahkan.');
    }

    // Perbarui data akun pengguna
    public function perbarui(Request $request, User $user): RedirectResponse
    {
        $dataValid = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'peran' => ['required', Rule::in(['admin', 'petugas', 'pelanggan'])],
            'nik' => ['nullable', 'digits:16', Rule::unique('users', 'nik')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'email' => strtolower($dataValid['email']),
            'no_hp' => $dataValid['no_hp'] ?? null,
            'peran' => $dataValid['peran'],
            'nik' => $dataValid['nik'] ?: null,
        ];

        if (! empty($dataValid['password'])) {
            $payload['password'] = Hash::make($dataValid['password']);
        }

        $user->update($payload);

        return redirect()->route('admin.pengguna.index')->with('sukses', 'Data pengguna berhasil diperbarui.');
    }

    // Hapus akun pengguna selain akun yang sedang login
    public function hapus(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.pengguna.index')->with('galat', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return redirect()->route('admin.pengguna.index')->with('sukses', 'Akun pengguna berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriAlat;
use App\Providers\AppServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaKategoriController extends Controller
{
    // Tampilkan daftar kategori alat camping
    public function indeks(): View
    {
        $daftarKategori = KategoriAlat::withCount('alatCamping')
            ->orderBy('nama_kategori')
            ->get();

        return view('admin.kategori.index', compact('daftarKategori'));
    }

    // Simpan kategori alat baru
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_alat,nama_kategori'],
        ]);

        KategoriAlat::create([
            'nama_kategori' => $dataValid['nama_kategori'],
            'slug' => Str::slug($dataValid['nama_kategori']),
        ]);

        Cache::forget(AppServiceProvider::CACHE_KATEGORI_NAVBAR);

        return redirect()->route('admin.kategori.index')->with('sukses', 'Kategori alat baru berhasil ditambahkan.');
    }

    // Perbarui data kategori alat
    public function perbarui(Request $request, KategoriAlat $kategoriAlat): RedirectResponse
    {
        $dataValid = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('kategori_alat', 'nama_kategori')->ignore($kategoriAlat->id)],
        ]);

        $kategoriAlat->update([
            'nama_kategori' => $dataValid['nama_kategori'],
            'slug' => Str::slug($dataValid['nama_kategori']),
        ]);

        Cache::forget(AppServiceProvider::CACHE_KATEGORI_NAVBAR);

        return redirect()->route('admin.kategori.index')->with('sukses', 'Kategori alat berhasil diperbarui.');
    }

    // Hapus kategori alat
    public function hapus(KategoriAlat $kategoriAlat): RedirectResponse
    {
        if ($kategoriAlat->alatCamping()->exists()) {
            return redirect()->route('admin.kategori.index')
                ->with('galat', 'Kategori tidak dapat dihapus karena masih memiliki data alat camping.');
        }

        $kategoriAlat->delete();

        Cache::forget(AppServiceProvider::CACHE_KATEGORI_NAVBAR);

        return redirect()->route('admin.kategori.index')->with('sukses', 'Kategori alat berhasil dihapus.');
    }
}


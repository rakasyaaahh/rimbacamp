<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriAlat;
use App\Providers\AppServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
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

    // Simpan kategori alat baru dengan jaminan slug unik & penanganan galat aman PostgreSQL
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_alat,nama_kategori'],
        ]);

        try {
            $nama = trim($dataValid['nama_kategori']);

            KategoriAlat::create([
                'nama_kategori' => $nama,
                'slug' => $this->buatSlugUnik($nama),
            ]);

            Cache::forget(AppServiceProvider::CACHE_KATEGORI_NAVBAR);

            return redirect()->route('admin.kategori.index')->with('sukses', 'Kategori alat baru berhasil ditambahkan.');
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan kategori alat baru', [
                'nama_kategori' => $dataValid['nama_kategori'],
                'galat' => $e->getMessage(),
            ]);

            return back()->withInput()->with('galat', 'Gagal menyimpan kategori alat baru. Pastikan nama kategori belum digunakan dan coba kembali.');
        }
    }

    // Perbarui data kategori alat
    public function perbarui(Request $request, KategoriAlat $kategoriAlat): RedirectResponse
    {
        $dataValid = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', Rule::unique('kategori_alat', 'nama_kategori')->ignore($kategoriAlat->id)],
        ]);

        try {
            $nama = trim($dataValid['nama_kategori']);

            $kategoriAlat->update([
                'nama_kategori' => $nama,
                'slug' => $this->buatSlugUnik($nama, $kategoriAlat->id),
            ]);

            Cache::forget(AppServiceProvider::CACHE_KATEGORI_NAVBAR);

            return redirect()->route('admin.kategori.index')->with('sukses', 'Kategori alat berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui kategori alat', [
                'kategori_id' => $kategoriAlat->id,
                'galat' => $e->getMessage(),
            ]);

            return back()->withInput()->with('galat', 'Gagal memperbarui kategori alat. Silakan coba kembali.');
        }
    }

    // Hapus kategori alat
    public function hapus(KategoriAlat $kategoriAlat): RedirectResponse
    {
        if ($kategoriAlat->alatCamping()->exists()) {
            return redirect()->route('admin.kategori.index')
                ->with('galat', 'Kategori tidak dapat dihapus karena masih memiliki data alat camping.');
        }

        try {
            $kategoriAlat->delete();
            Cache::forget(AppServiceProvider::CACHE_KATEGORI_NAVBAR);

            return redirect()->route('admin.kategori.index')->with('sukses', 'Kategori alat berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus kategori alat', [
                'kategori_id' => $kategoriAlat->id,
                'galat' => $e->getMessage(),
            ]);

            return redirect()->route('admin.kategori.index')
                ->with('galat', 'Gagal menghapus kategori alat. Silakan coba kembali.');
        }
    }

    // Buat slug unik agar nama berbeda yang menghasilkan slug sama tidak memicu Unique Violation di PostgreSQL
    private function buatSlugUnik(string $nama, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($nama) ?: 'kategori';
        $kandidat = $dasar;
        $penghitung = 2;

        while (
            KategoriAlat::query()
                ->where('slug', $kandidat)
                ->when($abaikanId, fn ($q) => $q->where('id', '!=', $abaikanId))
                ->exists()
        ) {
            $kandidat = $dasar.'-'.$penghitung;
            $penghitung++;
        }

        return $kandidat;
    }
}

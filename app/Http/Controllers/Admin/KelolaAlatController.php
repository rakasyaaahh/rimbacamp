<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatCamping;
use App\Models\KategoriAlat;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelolaAlatController extends Controller
{
    // Tampilkan daftar katalog alat camping (tanpa payload Base64 + pagination)
    public function indeks(Request $request): View
    {
        $rawKategori = $request->query('kategori_id');
        $kategoriId = is_string($rawKategori) && ctype_digit($rawKategori) ? (int) $rawKategori : null;

        $daftarKategori = KategoriAlat::orderBy('nama_kategori')->get(['id', 'nama_kategori']);
        $daftarAlat = AlatCamping::ringkasMedia()
            ->with('kategori:id,nama_kategori')
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.alat.index', compact('daftarAlat', 'daftarKategori', 'kategoriId'));
    }

    // Tampilkan form tambah alat camping baru
    public function tambah(): View
    {
        $daftarKategori = KategoriAlat::orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        return view('admin.alat.create', compact('daftarKategori'));
    }

    // Simpan data alat camping baru beserta gambar
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'kategori_id' => ['required', 'exists:kategori_alat,id'],
            'nama_alat' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'kelengkapan_standar' => ['required', 'string'],
            'harga_per_hari' => ['required', 'numeric', 'min:0'],
            'stok_total' => ['required', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ]);

        if ($request->hasFile('gambar')) {
            $dataValid['gambar'] = MediaHelper::toDataUri($request->file('gambar'));
        }

        AlatCamping::create($dataValid);

        return redirect()->route('admin.alat.index')->with('sukses', 'Alat camping baru berhasil ditambahkan ke katalog.');
    }

    // Tampilkan form ubah data alat camping
    public function ubah(AlatCamping $alatCamping): View
    {
        $daftarKategori = KategoriAlat::orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        return view('admin.alat.edit', compact('alatCamping', 'daftarKategori'));
    }

    // Perbarui data alat camping dan ganti gambar bila diunggah
    public function perbarui(Request $request, AlatCamping $alatCamping): RedirectResponse
    {
        $dataValid = $request->validate([
            'kategori_id' => ['required', 'exists:kategori_alat,id'],
            'nama_alat' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'kelengkapan_standar' => ['required', 'string'],
            'harga_per_hari' => ['required', 'numeric', 'min:0'],
            'stok_total' => ['required', 'integer', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ]);

        if ($request->hasFile('gambar')) {
            MediaHelper::deleteIfLocal($alatCamping->gambar);
            $dataValid['gambar'] = MediaHelper::toDataUri($request->file('gambar'));
        }

        $alatCamping->update($dataValid);

        return redirect()->route('admin.alat.index')->with('sukses', 'Data alat camping berhasil diperbarui.');
    }

    // Hapus data alat camping beserta gambarnya
    public function hapus(AlatCamping $alatCamping): RedirectResponse
    {
        MediaHelper::deleteIfLocal($alatCamping->gambar);

        $alatCamping->delete();

        return redirect()->route('admin.alat.index')->with('sukses', 'Alat camping berhasil dihapus dari katalog.');
    }
}


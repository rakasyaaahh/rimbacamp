<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatCamping;
use App\Models\DetailPaketSewa;
use App\Models\PaketSewa;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KelolaPaketController extends Controller
{
    // Tampilkan daftar paket sewa beserta isi perlengkapannya (tanpa payload Base64 gambar)
    public function indeks(): View
    {
        $daftarPaket = PaketSewa::query()
            ->select(['id', 'nama_paket', 'deskripsi', 'harga_paket', 'created_at', 'updated_at'])
            ->with(['detailPaket.alat:id,nama_alat'])
            ->latest()
            ->get();

        $daftarAlat = AlatCamping::select(['id', 'nama_alat'])
            ->orderBy('nama_alat')
            ->get();

        return view('admin.paket.index', compact('daftarPaket', 'daftarAlat'));
    }

    // Simpan paket sewa baru beserta rincian alat
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $this->validasiPaket($request);

        DB::transaction(function () use ($request, $dataValid) {
            $gambar = $request->hasFile('gambar') ? MediaHelper::toDataUri($request->file('gambar')) : null;

            $paket = PaketSewa::create([
                'nama_paket' => $dataValid['nama_paket'],
                'deskripsi' => $dataValid['deskripsi'],
                'harga_paket' => $dataValid['harga_paket'],
                'gambar' => $gambar,
            ]);

            $this->sinkronDetailPaket($paket, $dataValid['item_alat']);
        });

        return redirect()->route('admin.paket.index')->with('sukses', 'Paket sewa baru berhasil ditambahkan.');
    }

    // Perbarui paket sewa beserta rincian alat
    public function perbarui(Request $request, PaketSewa $paketSewa): RedirectResponse
    {
        $dataValid = $this->validasiPaket($request);

        DB::transaction(function () use ($request, $paketSewa, $dataValid) {
            $gambar = $paketSewa->gambar;
            if ($request->hasFile('gambar')) {
                MediaHelper::deleteIfLocal($gambar);
                $gambar = MediaHelper::toDataUri($request->file('gambar'));
            }

            $paketSewa->update([
                'nama_paket' => $dataValid['nama_paket'],
                'deskripsi' => $dataValid['deskripsi'],
                'harga_paket' => $dataValid['harga_paket'],
                'gambar' => $gambar,
            ]);

            $paketSewa->detailPaket()->delete();
            $this->sinkronDetailPaket($paketSewa, $dataValid['item_alat']);
        });

        return redirect()->route('admin.paket.index')->with('sukses', 'Paket sewa berhasil diperbarui.');
    }

    // Hapus paket sewa beserta gambarnya
    public function hapus(PaketSewa $paketSewa): RedirectResponse
    {
        MediaHelper::deleteIfLocal($paketSewa->gambar);

        $paketSewa->delete();

        return redirect()->route('admin.paket.index')->with('sukses', 'Paket sewa berhasil dihapus.');
    }

    // Validasi input paket sewa
    private function validasiPaket(Request $request): array
    {
        return $request->validate([
            'nama_paket' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'harga_paket' => ['required', 'numeric', 'min:0'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'item_alat' => ['required', 'array', 'min:1'],
            'item_alat.*.alat_id' => ['required', 'exists:alat_camping,id'],
            'item_alat.*.jumlah_dalam_paket' => ['required', 'integer', 'min:1'],
        ]);
    }

    // Simpan ulang daftar alat di dalam paket
    private function sinkronDetailPaket(PaketSewa $paket, array $daftarItem): void
    {
        $tergabung = collect($daftarItem)
            ->groupBy('alat_id')
            ->map(fn ($grup, $alatId) => [
                'paket_id' => $paket->id,
                'alat_id' => (int) $alatId,
                'jumlah_dalam_paket' => $grup->sum('jumlah_dalam_paket'),
            ]);

        foreach ($tergabung as $baris) {
            DetailPaketSewa::create($baris);
        }
    }
}


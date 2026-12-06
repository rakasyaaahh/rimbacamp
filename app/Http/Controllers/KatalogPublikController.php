<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use App\Models\KategoriAlat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogPublikController extends Controller
{
    // Tampilkan halaman beranda daftar alat beserta status ketersediaan hari ini (tanpa N+1 & tanpa Base64)
    public function beranda(Request $request): View
    {
        $hariIni = Carbon::today()->toDateString();
        $rawKategori = $request->query('kategori_id');
        // Validasi numerik agar query PostgreSQL tidak pernah melempar error 22P02
        $kategoriId = is_string($rawKategori) && ctype_digit($rawKategori) ? (int) $rawKategori : null;

        $keranjang = KeranjangController::ambilKeranjangNormal();

        $tanggalAmbilDefault = $request->query('tanggal_sewa', $keranjang['tanggal_sewa']);
        $tanggalKembaliDefault = $request->query('tanggal_kembali', $keranjang['tanggal_kembali']);

        $daftarKategori = KategoriAlat::withCount('alatCamping')
            ->orderBy('nama_kategori')
            ->get();

        $jumlahPerKategori = $daftarKategori->pluck('alat_camping_count', 'id');
        $totalSemuaAlat = (int) $jumlahPerKategori->sum();

        $daftarAlat = AlatCamping::ringkasMedia()
            ->with('kategori:id,nama_kategori')
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->orderBy('nama_alat')
            ->paginate(12)
            ->withQueryString();

        $stokHariIniBatch = AlatCamping::hitungStokTersediaBatch($daftarAlat->items(), $hariIni, $hariIni);
        foreach ($daftarAlat as $alat) {
            $alat->sisa_hari_ini = (int) ($stokHariIniBatch[$alat->id] ?? 0);
        }

        return view('publik.beranda', compact(
            'daftarAlat',
            'daftarKategori',
            'jumlahPerKategori',
            'totalSemuaAlat',
            'kategoriId',
            'tanggalAmbilDefault',
            'tanggalKembaliDefault'
        ));
    }

    // Tampilkan detail alat camping dan hasil simulasi ketersediaan rentang tanggal
    public function detailAlat(Request $request, AlatCamping $alatCamping): View
    {
        $alatCamping->load('kategori');
        $hariIni = Carbon::today()->toDateString();
        $sisaHariIni = $alatCamping->hitungStokTersedia($hariIni, $hariIni);
        $keranjang = KeranjangController::ambilKeranjangNormal();
        $tanggalSewaDefault = $request->query('tanggal_sewa', $keranjang['tanggal_sewa']);
        $tanggalKembaliDefault = $request->query('tanggal_kembali', $keranjang['tanggal_kembali']);
        $hasilSimulasi = null;

        if ($request->filled(['tanggal_sewa', 'tanggal_kembali', 'jumlah'])) {
            $dataValid = $request->validate([
                'tanggal_sewa' => ['required', 'date', 'after_or_equal:today'],
                'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
                'jumlah' => ['required', 'integer', 'min:1'],
            ], [
                'tanggal_sewa.after_or_equal' => 'Tanggal mulai sewa minimal adalah hari ini.',
                'tanggal_kembali.after' => 'Tanggal kembali harus setelah tanggal sewa.',
            ]);

            $stokTersedia = $alatCamping->hitungStokTersedia($dataValid['tanggal_sewa'], $dataValid['tanggal_kembali']);
            $durasiHari = max(1, Carbon::parse($dataValid['tanggal_sewa'])->diffInDays(Carbon::parse($dataValid['tanggal_kembali'])));
            $jumlahDiminta = (int) $dataValid['jumlah'];
            $totalBiaya = $durasiHari * $jumlahDiminta * (float) $alatCamping->harga_per_hari;

            $hasilSimulasi = [
                'tanggal_sewa' => $dataValid['tanggal_sewa'],
                'tanggal_kembali' => $dataValid['tanggal_kembali'],
                'durasi_hari' => $durasiHari,
                'jumlah_diminta' => $jumlahDiminta,
                'stok_tersedia' => $stokTersedia,
                'cukup' => $stokTersedia >= $jumlahDiminta,
                'total_biaya' => $totalBiaya,
            ];
        }

        return view('publik.detail-alat', compact(
            'alatCamping',
            'sisaHariIni',
            'hasilSimulasi',
            'tanggalSewaDefault',
            'tanggalKembaliDefault'
        ));
    }
}

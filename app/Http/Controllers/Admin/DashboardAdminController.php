<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatCamping;
use App\Models\KategoriAlat;
use App\Models\Penyewaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardAdminController extends Controller
{
    // Tampilkan ringkasan statistik dan data grafik dashboard admin (hemat query & tanpa kolom Base64)
    public function indeks(): View
    {
        $hitunganStatus = Penyewaan::selectRaw('status_sewa, COUNT(*) as total')
            ->groupBy('status_sewa')
            ->pluck('total', 'status_sewa');

        $statistik = [
            'total_alat' => AlatCamping::count(),
            'total_kategori' => KategoriAlat::count(),
            'penyewaan_aktif' => (int) (($hitunganStatus['menunggu_acc'] ?? 0) + ($hitunganStatus['siap_diambil'] ?? 0) + ($hitunganStatus['sedang_disewa'] ?? 0)),
            'total_pelanggan' => User::where('peran', 'pelanggan')->count(),
            'total_pendapatan' => (float) Penyewaan::whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])->sum('jumlah_dibayar'),
        ];

        // 1 query ringan untuk seluruh rekap 6 bulan terakhir (menggantikan 12 query terpisah)
        $awalEnamBulan = Carbon::now()->subMonths(5)->startOfMonth();
        $barisEnamBulan = Penyewaan::query()
            ->select(['created_at', 'status_sewa', 'jumlah_dibayar'])
            ->where('created_at', '>=', $awalEnamBulan)
            ->get()
            ->groupBy(fn (Penyewaan $item) => $item->created_at?->format('Y-m') ?? '');

        $grafikBulanan = collect(range(5, 0))->map(function (int $mundur) use ($barisEnamBulan) {
            $bulan = Carbon::now()->subMonths($mundur);
            $kunci = $bulan->format('Y-m');
            $grup = $barisEnamBulan->get($kunci, collect());

            return [
                'label' => $bulan->locale('id')->translatedFormat('M Y'),
                'transaksi' => $grup->count(),
                'pendapatan' => (float) $grup
                    ->whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])
                    ->sum('jumlah_dibayar'),
            ];
        });

        $statusList = [
            'menunggu_acc' => 'Menunggu ACC',
            'siap_diambil' => 'Siap Diambil',
            'sedang_disewa' => 'Sedang Disewa',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];

        $grafikStatus = collect($statusList)->map(fn (string $label, string $kode) => [
            'label' => $label,
            'total' => (int) ($hitunganStatus[$kode] ?? 0),
        ])->values();

        $grafikKategori = KategoriAlat::withCount('alatCamping')
            ->orderBy('nama_kategori')
            ->get()
            ->map(fn (KategoriAlat $kategori) => [
                'label' => $kategori->nama_kategori,
                'total' => $kategori->alat_camping_count,
            ]);

        $transaksiTerbaru = Penyewaan::tanpaMedia()
            ->with([
                'pelanggan:id,nama_lengkap',
                'detailPenyewaan.alat:id,nama_alat',
            ])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('statistik', 'grafikBulanan', 'grafikStatus', 'grafikKategori', 'transaksiTerbaru'));
    }
}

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
    // Tampilkan ringkasan statistik dan data grafik dashboard admin
    public function indeks(): View
    {
        $statistik = [
            'total_alat' => AlatCamping::count(),
            'total_kategori' => KategoriAlat::count(),
            'penyewaan_aktif' => Penyewaan::whereIn('status_sewa', ['menunggu_acc', 'siap_diambil', 'sedang_disewa'])->count(),
            'total_pelanggan' => User::where('peran', 'pelanggan')->count(),
            'total_pendapatan' => Penyewaan::whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])->sum('jumlah_dibayar'),
        ];

        $grafikBulanan = collect(range(5, 0))->map(function (int $mundur) {
            $bulan = Carbon::now()->subMonths($mundur);
            $query = Penyewaan::whereYear('created_at', $bulan->year)->whereMonth('created_at', $bulan->month);

            return [
                'label' => $bulan->locale('id')->translatedFormat('M Y'),
                'transaksi' => (clone $query)->count(),
                'pendapatan' => (float) (clone $query)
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

        $hitunganStatus = Penyewaan::selectRaw('status_sewa, COUNT(*) as total')
            ->groupBy('status_sewa')
            ->pluck('total', 'status_sewa');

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

        $transaksiTerbaru = Penyewaan::with(['pelanggan', 'detailPenyewaan.alat'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('statistik', 'grafikBulanan', 'grafikStatus', 'grafikKategori', 'transaksiTerbaru'));
    }
}

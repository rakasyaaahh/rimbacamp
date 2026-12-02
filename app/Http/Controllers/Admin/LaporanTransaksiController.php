<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Penyewaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanTransaksiController extends Controller
{
    // Tampilkan rekap dan filter laporan transaksi penyewaan
    public function indeks(Request $request): View
    {
        $tanggalMulai = $request->query('tanggal_mulai');
        $tanggalAkhir = $request->query('tanggal_akhir');
        $statusSewa = $request->query('status_sewa');

        $daftarTransaksi = Penyewaan::with(['pelanggan', 'detailPenyewaan.alat'])
            ->when($tanggalMulai, fn ($q) => $q->whereDate('tanggal_sewa', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('tanggal_sewa', '<=', $tanggalAkhir))
            ->when($statusSewa, fn ($q) => $q->where('status_sewa', $statusSewa))
            ->latest()
            ->get();

        $totalTransaksi = $daftarTransaksi->count();
        $transaksiSelesai = $daftarTransaksi->where('status_sewa', 'selesai')->count();
        $totalPemasukan = $daftarTransaksi
            ->whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])
            ->sum('jumlah_dibayar');

        return view('admin.laporan.index', compact(
            'daftarTransaksi',
            'totalTransaksi',
            'transaksiSelesai',
            'totalPemasukan',
            'tanggalMulai',
            'tanggalAkhir',
            'statusSewa'
        ));
    }

    // Perbarui status transaksi dari halaman laporan dengan validasi pelunasan DP & denda
    public function perbaruiStatus(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $dataValid = $request->validate([
            'status_sewa' => ['required', Rule::in(['menunggu_acc', 'ditolak', 'siap_diambil', 'sedang_disewa', 'selesai', 'dibatalkan'])],
        ]);

        if ($dataValid['status_sewa'] === 'selesai') {
            if ($penyewaan->memilikiTagihanDpBelumLunas()) {
                return back()->with('galat', 'Pesanan tidak dapat diselesaikan sebelum sisa pembayaran DP dilunasi.');
            }

            if ($penyewaan->denda()->where('status_bayar', 'belum_lunas')->exists()) {
                return back()->with('galat', 'Pesanan tidak dapat diselesaikan sebelum seluruh denda dilunasi.');
            }
        }

        $penyewaan->update(['status_sewa' => $dataValid['status_sewa']]);

        return redirect()->route('admin.laporan.index')->with('sukses', 'Status transaksi berhasil diperbarui.');
    }

    // Hapus data transaksi penyewaan
    public function hapus(Penyewaan $penyewaan): RedirectResponse
    {
        $penyewaan->delete();

        return redirect()->route('admin.laporan.index')->with('sukses', 'Transaksi penyewaan berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanTransaksiExcelExport;
use App\Http\Controllers\Controller;
use App\Models\Penyewaan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanTransaksiController extends Controller
{
    // Tampilkan rekap dan filter laporan transaksi penyewaan (tanpa kolom Base64 + pagination)
    public function indeks(Request $request): View
    {
        [$tanggalMulai, $tanggalAkhir, $statusSewa] = $this->normalisasiFilter($request);

        $baseQuery = $this->filterDasar($tanggalMulai, $tanggalAkhir, $statusSewa);

        $totalTransaksi = (clone $baseQuery)->count();
        $transaksiSelesai = (clone $baseQuery)->where('status_sewa', 'selesai')->count();
        $totalPemasukan = (float) (clone $baseQuery)
            ->whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])
            ->sum('jumlah_dibayar');

        $daftarTransaksi = $this->queryLaporan($tanggalMulai, $tanggalAkhir, $statusSewa)
            ->paginate(15)
            ->withQueryString();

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

    // Ekspor rekap laporan transaksi penyewaan ke file Excel (.xlsx) terformat rapi
    public function eksporExcel(Request $request): StreamedResponse
    {
        [$tanggalMulai, $tanggalAkhir, $statusSewa] = $this->normalisasiFilter($request);

        $daftarTransaksi = $this->queryLaporan($tanggalMulai, $tanggalAkhir, $statusSewa)->get();
        $eksportir = new LaporanTransaksiExcelExport($daftarTransaksi, [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'status_sewa' => $statusSewa,
        ]);

        $namaFile = 'Laporan-Transaksi-RimbaCamp-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($eksportir): void {
            $eksportir->tulisKeOutput();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    // Cetak laporan transaksi penyewaan dalam bentuk dokumen PDF A4 Landscape siap cetak
    public function eksporPdf(Request $request): Response|RedirectResponse
    {
        [$tanggalMulai, $tanggalAkhir, $statusSewa] = $this->normalisasiFilter($request);

        try {
            $dompdfTemp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'dompdf';
            if (! is_dir($dompdfTemp)) {
                @mkdir($dompdfTemp, 0775, true);
            }

            $daftarTransaksi = $this->queryLaporan($tanggalMulai, $tanggalAkhir, $statusSewa)->get();

            $totalTransaksi = $daftarTransaksi->count();
            $transaksiSelesai = $daftarTransaksi->where('status_sewa', 'selesai')->count();
            $totalNilaiSewa = (float) $daftarTransaksi->sum('total_harga');
            $totalPemasukan = (float) $daftarTransaksi
                ->whereIn('status_sewa', ['siap_diambil', 'sedang_disewa', 'selesai'])
                ->sum('jumlah_dibayar');
            $totalDenda = (float) $daftarTransaksi->sum(fn (Penyewaan $sewa) => ($sewa->denda ?? collect())->sum('nominal_denda'));

            // Prioritaskan logo JPEG non-alpha agar DomPDF berjalan cepat tanpa membutuhkan ekstensi GD di serverless
            $logoBase64 = null;
            $pathLogoJpg = public_path('images/logo-rimbacamp-pdf.jpg');
            $pathLogoPng = public_path('images/logo-rimbacamp-mark.png');
            if (file_exists($pathLogoJpg) && is_readable($pathLogoJpg)) {
                $isiLogo = @file_get_contents($pathLogoJpg);
                if ($isiLogo !== false && $isiLogo !== '') {
                    $logoBase64 = 'data:image/jpeg;base64,'.base64_encode($isiLogo);
                }
            } elseif (extension_loaded('gd') && file_exists($pathLogoPng) && is_readable($pathLogoPng)) {
                $isiLogo = @file_get_contents($pathLogoPng);
                if ($isiLogo !== false && $isiLogo !== '') {
                    $logoBase64 = 'data:image/png;base64,'.base64_encode($isiLogo);
                }
            }

            $waktuCetak = now('Asia/Jakarta')->locale('id');
            $namaAdmin = $request->user()?->nama_lengkap ?? 'Administrator';

            $dataPdf = [
                'daftarTransaksi' => $daftarTransaksi,
                'totalTransaksi' => $totalTransaksi,
                'transaksiSelesai' => $transaksiSelesai,
                'totalNilaiSewa' => $totalNilaiSewa,
                'totalPemasukan' => $totalPemasukan,
                'totalDenda' => $totalDenda,
                'tanggalMulai' => $tanggalMulai,
                'tanggalAkhir' => $tanggalAkhir,
                'statusSewa' => $statusSewa,
                'logoBase64' => $logoBase64,
                'waktuCetak' => $waktuCetak,
                'namaAdmin' => $namaAdmin,
            ];

            $pdf = Pdf::setOptions([
                'tempDir' => $dompdfTemp,
                'fontDir' => $dompdfTemp,
                'fontCache' => $dompdfTemp,
                'chroot' => realpath(base_path()) ?: base_path(),
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
                'defaultFont' => 'sans-serif',
            ])->loadView('admin.laporan.pdf', $dataPdf)->setPaper('a4', 'landscape');

            $namaFile = 'Laporan-Transaksi-RimbaCamp-'.$waktuCetak->format('Ymd').'.pdf';

            if ($request->boolean('download')) {
                return $pdf->download($namaFile);
            }

            return $pdf->stream($namaFile);
        } catch (\Throwable $e) {
            Log::error('PDF Laporan Error: '.$e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect()
                ->route('admin.laporan.index', $request->only(['tanggal_mulai', 'tanggal_akhir', 'status_sewa']))
                ->with('galat', 'Gagal membuat dokumen PDF laporan saat ini. Silakan coba beberapa saat lagi.');
        }
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function normalisasiFilter(Request $request): array
    {
        $mulai = $request->query('tanggal_mulai', $request->query('dari_tanggal'));
        $akhir = $request->query('tanggal_akhir', $request->query('sampai_tanggal'));
        $status = $request->query('status_sewa', $request->query('status'));

        $tanggalMulai = is_string($mulai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai) ? $mulai : null;
        $tanggalAkhir = is_string($akhir) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir) ? $akhir : null;
        $statusValid = ['menunggu_acc', 'siap_diambil', 'sedang_disewa', 'selesai', 'ditolak', 'dibatalkan'];
        $statusSewa = is_string($status) && in_array($status, $statusValid, true) ? $status : null;

        return [$tanggalMulai, $tanggalAkhir, $statusSewa];
    }

    private function filterDasar(?string $tanggalMulai, ?string $tanggalAkhir, ?string $statusSewa): Builder
    {
        return Penyewaan::query()
            ->when($tanggalMulai, fn ($q) => $q->whereDate('tanggal_sewa', '>=', $tanggalMulai))
            ->when($tanggalAkhir, fn ($q) => $q->whereDate('tanggal_sewa', '<=', $tanggalAkhir))
            ->when($statusSewa, fn ($q) => $q->where('status_sewa', $statusSewa));
    }

    private function queryLaporan(?string $tanggalMulai, ?string $tanggalAkhir, ?string $statusSewa): Builder
    {
        return $this->filterDasar($tanggalMulai, $tanggalAkhir, $statusSewa)
            ->tanpaMedia()
            ->with([
                'pelanggan:id,nama_lengkap,email,no_hp',
                'detailPenyewaan.alat:id,kategori_id,nama_alat',
                'detailPenyewaan.alat.kategori:id,nama_kategori',
                'paymentMethod:id,name',
                'denda:id,penyewaan_id,jenis_denda,nominal_denda,status_bayar',
            ])
            ->latest();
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

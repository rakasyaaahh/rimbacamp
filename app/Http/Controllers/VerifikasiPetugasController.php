<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use App\Models\Denda;
use App\Models\PaymentMethod;
use App\Models\Penyewaan;
use App\Services\LayananCekNik;
use App\Support\MediaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerifikasiPetugasController extends Controller
{
    // Ringkasan pesanan masuk (menunggu_acc) super ringan tanpa kolom Base64 untuk View Composer & endpoint JSON
    public static function ambilRingkasanNotifikasi(): array
    {
        $jumlah = Penyewaan::where('status_sewa', 'menunggu_acc')->count();

        $daftarTerbaru = Penyewaan::query()
            ->select(['id', 'kode_booking', 'user_id', 'total_harga', 'created_at'])
            ->with('pelanggan:id,nama_lengkap')
            ->where('status_sewa', 'menunggu_acc')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Penyewaan $sewa) => [
                'id' => $sewa->id,
                'kode_booking' => $sewa->kode_booking,
                'nama_penyewa' => $sewa->pelanggan?->nama_lengkap ?? 'Pelanggan',
                'total_harga' => 'Rp '.number_format((float) $sewa->total_harga, 0, ',', '.'),
                'waktu_relatif' => $sewa->created_at?->locale('id')->diffForHumans() ?? '',
                'url' => route('petugas.verifikasi.detail', $sewa),
            ])
            ->values()
            ->all();

        return [
            'count' => $jumlah,
            'items' => $daftarTerbaru,
        ];
    }

    // Endpoint JSON ringan notifikasi pesanan masuk khusus Admin & Petugas
    public function notifikasiPesanan(): JsonResponse
    {
        return response()->json(self::ambilRingkasanNotifikasi());
    }

    // Tampilkan daftar antrean pesanan untuk petugas dan admin (tanpa kolom Base64 + pagination)
    public function daftarAntrean(Request $request): View
    {
        $statusQuery = $request->query('status');
        $statusValid = ['menunggu_acc', 'siap_diambil', 'sedang_disewa', 'selesai', 'ditolak', 'dibatalkan'];
        $filterStatus = is_string($statusQuery) && in_array($statusQuery, $statusValid, true) ? $statusQuery : null;

        $daftarAntrean = Penyewaan::tanpaMedia()
            ->with([
                'pelanggan:id,nama_lengkap,email,no_hp',
                'detailPenyewaan.alat:id,kategori_id,nama_alat',
                'detailPenyewaan.alat.kategori:id,nama_kategori',
                'paymentMethod:id,name',
                'settledBy:id,nama_lengkap',
            ])
            ->when(
                $filterStatus,
                fn ($q) => $q->where('status_sewa', $filterStatus),
                fn ($q) => $q->whereIn('status_sewa', ['menunggu_acc', 'siap_diambil', 'sedang_disewa'])
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $hitunganStatus = Penyewaan::selectRaw('status_sewa, COUNT(*) as total')
            ->whereIn('status_sewa', ['menunggu_acc', 'siap_diambil', 'sedang_disewa', 'selesai'])
            ->groupBy('status_sewa')
            ->pluck('total', 'status_sewa');

        $ringkasanAntrean = [
            'menunggu_acc' => (int) ($hitunganStatus['menunggu_acc'] ?? 0),
            'siap_diambil' => (int) ($hitunganStatus['siap_diambil'] ?? 0),
            'sedang_disewa' => (int) ($hitunganStatus['sedang_disewa'] ?? 0),
            'selesai' => (int) ($hitunganStatus['selesai'] ?? 0),
        ];

        $daftarMetodePelunasan = PaymentMethod::aktif()
            ->select(['id', 'name', 'type'])
            ->orderBy('id')
            ->get();

        return view('petugas.antrean', compact('daftarAntrean', 'filterStatus', 'ringkasanAntrean', 'daftarMetodePelunasan'));
    }

    // Tampilkan detail verifikasi berdampingan antara foto KTP, bukti bayar, pelunasan DP, dan data API NIK
    public function detailVerifikasi(Penyewaan $penyewaan, LayananCekNik $layananCekNik): View
    {
        $penyewaan->load(['pelanggan', 'petugas', 'detailPenyewaan.alat.kategori', 'denda', 'paymentMethod', 'settledBy', 'createdBy']);

        $dataApiNik = null;
        if (! empty($penyewaan->pelanggan->nik)) {
            $dataApiNik = $layananCekNik->periksaNik($penyewaan->pelanggan->nik);
        }

        $daftarMetodePelunasan = PaymentMethod::aktif()->orderBy('id')->get();

        return view('petugas.detail-verifikasi', compact('penyewaan', 'dataApiNik', 'daftarMetodePelunasan'));
    }

    // Setujui pesanan (ACC) secara atomik dengan cek ulang ketersediaan stok & lockForUpdate
    public function setujuiPesanan(Penyewaan $penyewaan): RedirectResponse
    {
        $hasil = DB::transaction(function () use ($penyewaan): array {
            /** @var Penyewaan $terkunci */
            $terkunci = Penyewaan::with('detailPenyewaan')
                ->whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status_sewa !== 'menunggu_acc') {
                return ['status' => 'bukan_menunggu'];
            }

            $alatIds = $terkunci->detailPenyewaan->pluck('alat_id')->unique()->sort()->values()->all();
            $daftarAlat = AlatCamping::whereIn('id', $alatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $tanggalSewa = $terkunci->tanggal_sewa->toDateString();
            $tanggalKembali = $terkunci->tanggal_kembali->toDateString();

            foreach ($terkunci->detailPenyewaan as $detail) {
                /** @var AlatCamping|null $alat */
                $alat = $daftarAlat->get($detail->alat_id);
                if (! $alat) {
                    return ['status' => 'alat_hilang'];
                }

                $stokTersedia = $alat->hitungStokTersedia($tanggalSewa, $tanggalKembali, $terkunci->id);
                if ($stokTersedia < (int) $detail->jumlah) {
                    return [
                        'status' => 'stok_kurang',
                        'nama_alat' => $alat->nama_alat,
                        'stok_tersedia' => $stokTersedia,
                    ];
                }
            }

            $terkunci->update([
                'status_sewa' => 'siap_diambil',
                'petugas_id' => Auth::id(),
                'catatan_penolakan' => null,
            ]);

            return ['status' => 'ok'];
        });

        if ($hasil['status'] === 'bukan_menunggu') {
            return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
                ->with('galat', 'Pesanan ini sudah diproses sebelumnya dan tidak lagi berstatus Menunggu ACC.');
        }

        if ($hasil['status'] === 'alat_hilang') {
            return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
                ->with('galat', 'Salah satu perlengkapan dalam pesanan sudah dihapus dari katalog.');
        }

        if ($hasil['status'] === 'stok_kurang') {
            return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
                ->with('galat', "Stok {$hasil['nama_alat']} tidak mencukupi untuk disetujui pada jadwal tersebut (tersisa {$hasil['stok_tersedia']} unit).");
        }

        return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
            ->with('sukses', 'Pesanan berhasil di-ACC dan berstatus Siap Diambil.');
    }

    // Tolak pesanan dengan catatan penolakan wajib (hanya untuk pesanan menunggu_acc)
    public function tolakPesanan(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        if ($penyewaan->status_sewa !== 'menunggu_acc') {
            return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
                ->with('galat', 'Hanya pesanan berstatus Menunggu ACC yang dapat ditolak.');
        }

        $dataValid = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'min:5'],
        ], [
            'catatan_penolakan.required' => 'Catatan alasan penolakan wajib diisi.',
        ]);

        $penyewaan->update([
            'status_sewa' => 'ditolak',
            'petugas_id' => Auth::id(),
            'catatan_penolakan' => $dataValid['catatan_penolakan'],
        ]);

        return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
            ->with('sukses', 'Pesanan telah ditolak beserta catatan penolakan.');
    }

    // Proses serah terima alat di toko dan tahan KTP fisik secara atomik
    public function serahTerimaToko(Penyewaan $penyewaan): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($penyewaan): bool {
            /** @var Penyewaan $terkunci */
            $terkunci = Penyewaan::whereKey($penyewaan->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->status_sewa !== 'siap_diambil') {
                return false;
            }

            $terkunci->update([
                'status_sewa' => 'sedang_disewa',
                'status_jaminan_ktp' => 'ditahan_di_toko',
                'ktp_physical_match' => true,
                'ktp_status' => 'verified',
                'pickup_at' => now(),
                'petugas_id' => Auth::id(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
                ->with('galat', 'Serah terima hanya dapat diproses untuk pesanan berstatus Siap Diambil.');
        }

        $penyewaan->refresh();
        $pesan = $penyewaan->adalahDpBelumLunas()
            ? 'Serah terima berhasil dan alat sedang disewa. Jangan lupa catat bukti pelunasan sisa DP pelanggan.'
            : 'Serah terima berhasil. Alat sedang disewa dan KTP ditahan di toko.';

        return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
            ->with('sukses', $pesan);
    }

    // Catat pelunasan sisa pembayaran DP beserta bukti pelunasan secara atomik
    public function pelunasanDp(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        if (! $penyewaan->adalahDpBelumLunas()) {
            return back()->with('galat', 'Transaksi ini tidak memiliki sisa tagihan DP yang perlu dilunasi.');
        }

        $dataValid = $request->validate([
            'settlement_method' => ['required', 'string', 'max:100'],
            'settlement_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'settlement_note' => ['nullable', 'string', 'max:500'],
        ], [
            'settlement_method.required' => 'Metode pelunasan wajib dipilih.',
            'settlement_proof.required' => 'Bukti pelunasan DP wajib diunggah.',
            'settlement_proof.image' => 'Bukti pelunasan harus berupa gambar (JPG, PNG, atau WEBP).',
            'settlement_proof.max' => 'Ukuran file bukti pelunasan maksimal 15 MB.',
        ]);

        $pathBukti = MediaHelper::toDataUri($request->file('settlement_proof'));

        $berhasil = DB::transaction(function () use ($penyewaan, $dataValid, $pathBukti): bool {
            /** @var Penyewaan $terkunci */
            $terkunci = Penyewaan::whereKey($penyewaan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->adalahDpBelumLunas()) {
                return false;
            }

            $dpAwal = $terkunci->nominalDpAwal();

            $terkunci->update([
                'dp_amount' => $dpAwal,
                'remaining_amount' => 0,
                'jumlah_dibayar' => $terkunci->total_harga,
                'payment_type' => 'dp',
                'payment_status' => 'paid',
                'settlement_proof' => $pathBukti,
                'settlement_method' => $dataValid['settlement_method'],
                'settlement_note' => $dataValid['settlement_note'] ?? null,
                'settled_at' => now(),
                'settled_by' => Auth::id(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return back()->with('galat', 'Pelunasan DP transaksi ini sudah dicatat sebelumnya.');
        }

        return back()->with('sukses', 'Pelunasan DP berhasil dicatat. Status pembayaran transaksi kini Lunas.');
    }

    // Tampilkan halaman struk cetak transaksi lengkap (termasuk bukti DP & pelunasan)
    public function cetakStruk(Penyewaan $penyewaan): View
    {
        $penyewaan->load(['pelanggan', 'petugas', 'detailPenyewaan.alat.kategori', 'denda', 'paymentMethod', 'settledBy', 'createdBy']);

        return view('petugas.struk', compact('penyewaan'));
    }

    // Proses pengembalian alat di toko secara atomik, wajib DP lunas dan seluruh denda dilunasi bersamaan
    public function pengembalianToko(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        if ($penyewaan->status_sewa !== 'sedang_disewa') {
            return back()->with('galat', 'Pengembalian hanya dapat diproses untuk pesanan yang sedang disewa.');
        }

        if ($penyewaan->memilikiTagihanDpBelumLunas()) {
            return back()->with('galat', 'Pesanan tidak dapat diselesaikan sebelum sisa pembayaran DP dilunasi.');
        }

        $dataValid = $request->validate([
            'tanggal_dikembalikan_aktual' => ['nullable', 'date', 'after_or_equal:'.$penyewaan->tanggal_sewa->toDateString()],
            'persen_kerusakan' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status_bayar_denda' => ['nullable', Rule::in(['belum_lunas', 'lunas'])],
            'catatan_kondisi' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_dikembalikan_aktual.after_or_equal' => 'Tanggal pengembalian aktual tidak boleh sebelum tanggal mulai sewa.',
        ]);

        $tanggalAktual = ! empty($dataValid['tanggal_dikembalikan_aktual'])
            ? Carbon::parse($dataValid['tanggal_dikembalikan_aktual'])->startOfDay()
            : Carbon::today()->startOfDay();
        $tanggalBatas = Carbon::parse($penyewaan->tanggal_kembali)->startOfDay();
        $hariTerlambat = $tanggalAktual->gt($tanggalBatas)
            ? (int) $tanggalBatas->diffInDays($tanggalAktual)
            : 0;

        $penyewaan->loadMissing('detailPenyewaan');
        $persenKerusakan = (int) ($dataValid['persen_kerusakan'] ?? 0);
        $nominalTerlambat = Denda::hitungDendaKeterlambatan($penyewaan, $hariTerlambat);
        $adaTerlambat = $hariTerlambat > 0 && $nominalTerlambat > 0;
        $adaDendaTersimpanBelumLunas = $penyewaan->denda()->where('status_bayar', 'belum_lunas')->exists();
        $adaDenda = $persenKerusakan > 0 || $adaTerlambat || $adaDendaTersimpanBelumLunas;

        if ($adaDenda && ($dataValid['status_bayar_denda'] ?? null) !== 'lunas') {
            return back()->withInput()->with('galat', 'Denda keterlambatan atau kerusakan wajib dilunasi bersamaan saat menyelesaikan pesanan.');
        }

        $catatanKondisi = $dataValid['catatan_kondisi'] ?: 'Lengkap dan kondisi baik';

        $hasil = DB::transaction(function () use ($penyewaan, $tanggalAktual, $tanggalBatas, $hariTerlambat, $persenKerusakan, $adaDendaTersimpanBelumLunas, $catatanKondisi): string {
            /** @var Penyewaan $terkunci */
            $terkunci = Penyewaan::with('detailPenyewaan')
                ->whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status_sewa !== 'sedang_disewa') {
                return 'sudah_diproses';
            }

            if ($terkunci->memilikiTagihanDpBelumLunas()) {
                return 'dp_belum_lunas';
            }

            $hariTerlambatFinal = $tanggalAktual->gt($tanggalBatas)
                ? (int) $tanggalBatas->diffInDays($tanggalAktual)
                : 0;
            $nominalTerlambatFinal = Denda::hitungDendaKeterlambatan($terkunci, $hariTerlambatFinal);

            $terkunci->update([
                'status_sewa' => 'selesai',
                'status_jaminan_ktp' => 'dikembalikan',
                'ktp_status' => 'returned',
                'tanggal_dikembalikan_aktual' => $tanggalAktual->toDateString(),
                'hari_terlambat' => $hariTerlambatFinal,
                'catatan_kondisi' => $catatanKondisi,
                'petugas_id' => Auth::id(),
            ]);

            if ($adaDendaTersimpanBelumLunas) {
                $terkunci->denda()
                    ->where('status_bayar', 'belum_lunas')
                    ->update(['status_bayar' => 'lunas']);
            }

            if ($hariTerlambatFinal > 0 && $nominalTerlambatFinal > 0) {
                $batasTeks = $tanggalBatas->copy()->locale('id')->translatedFormat('d M Y');
                $aktualTeks = $tanggalAktual->copy()->locale('id')->translatedFormat('d M Y');

                Denda::create([
                    'penyewaan_id' => $terkunci->id,
                    'jenis_denda' => 'keterlambatan',
                    'keterangan' => "Terlambat {$hariTerlambatFinal} hari (batas: {$batasTeks}, kembali: {$aktualTeks})",
                    'nominal_denda' => $nominalTerlambatFinal,
                    'status_bayar' => 'lunas',
                ]);
            }

            if ($persenKerusakan > 0) {
                $nominalKerusakan = Denda::hitungDendaKerusakan($terkunci, $persenKerusakan);
                Denda::create([
                    'penyewaan_id' => $terkunci->id,
                    'jenis_denda' => 'kerusakan',
                    'keterangan' => "Kerusakan {$persenKerusakan}% ({$catatanKondisi})",
                    'nominal_denda' => $nominalKerusakan,
                    'status_bayar' => 'lunas',
                ]);
            }

            return 'ok';
        });

        if ($hasil === 'sudah_diproses') {
            return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
                ->with('galat', 'Pengembalian pesanan ini sudah diproses sebelumnya.');
        }

        if ($hasil === 'dp_belum_lunas') {
            return back()->with('galat', 'Pesanan tidak dapat diselesaikan sebelum sisa pembayaran DP dilunasi.');
        }

        return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
            ->with('sukses', 'Pengembalian selesai. Alat telah diterima kembali dan KTP fisik telah dikembalikan.');
    }
}

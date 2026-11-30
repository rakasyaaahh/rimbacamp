<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use App\Models\DetailPenyewaan;
use App\Models\PaymentMethod;
use App\Models\Penyewaan;
use App\Services\LayananCekNik;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenyewaanPelangganController extends Controller
{
    // Tampilkan halaman checkout penyewaan alat beserta pilihan metode pembayaran aktif
    public function formCheckout(Request $request, AlatCamping $alatCamping): View|RedirectResponse
    {
        $tanggalSewa = $request->query('tanggal_sewa', Carbon::today()->toDateString());
        $tanggalKembali = $request->query('tanggal_kembali', Carbon::tomorrow()->toDateString());
        $jumlah = max(1, (int) $request->query('jumlah', 1));

        if (Carbon::parse($tanggalKembali)->lte(Carbon::parse($tanggalSewa))) {
            $tanggalKembali = Carbon::parse($tanggalSewa)->addDay()->toDateString();
        }

        $stokTersedia = $alatCamping->hitungStokTersedia($tanggalSewa, $tanggalKembali);
        if ($stokTersedia < $jumlah) {
            return redirect()->route('alat.detail', $alatCamping->id)
                ->with('galat', 'Stok alat tidak mencukupi pada rentang tanggal yang dipilih.');
        }

        $durasiHari = max(1, Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali)));
        $totalHarga = $durasiHari * $jumlah * (float) $alatCamping->harga_per_hari;

        $daftarMetode = PaymentMethod::aktif()
            ->where('type', '!=', 'cash')
            ->orderBy('id')
            ->get();

        if ($daftarMetode->isEmpty()) {
            $daftarMetode = PaymentMethod::aktif()->orderBy('id')->get();
        }

        return view('pelanggan.checkout', compact(
            'alatCamping',
            'tanggalSewa',
            'tanggalKembali',
            'jumlah',
            'durasiHari',
            'totalHarga',
            'stokTersedia',
            'daftarMetode'
        ));
    }

    // Endpoint AJAX untuk pratinjau data wilayah NIK sebelum submit
    public function cekNikAjax(Request $request, LayananCekNik $layananCekNik): JsonResponse
    {
        $request->validate([
            'nik' => ['required', 'digits:16'],
        ], [
            'nik.digits' => 'NIK wajib terdiri dari 16 digit angka.',
        ]);

        $hasil = $layananCekNik->periksaNik($request->input('nik'));

        return response()->json($hasil, $hasil['berhasil'] ? 200 : 422);
    }

    // Simpan transaksi penyewaan beserta validasi ulang API NIK dan metode pembayaran
    public function simpanCheckout(Request $request, AlatCamping $alatCamping, LayananCekNik $layananCekNik): RedirectResponse
    {
        $pengguna = Auth::user();

        $dataValid = $request->validate([
            'tanggal_sewa' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tipe_pembayaran' => ['required', Rule::in(['dp', 'lunas'])],
            'payment_method_id' => [
                'required',
                Rule::exists('payment_methods', 'id')->where('is_active', true),
            ],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('users', 'nik')->ignore($pengguna->id),
            ],
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_ktp_jaminan' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'setuju_ketentuan' => ['required_without:setuju_ambil_di_toko', 'accepted'],
        ], [
            'payment_method_id.required' => 'Silakan pilih metode pembayaran.',
            'payment_method_id.exists' => 'Metode pembayaran yang dipilih tidak valid atau sudah nonaktif.',
            'nik.digits' => 'NIK wajib berjumlah tepat 16 digit angka.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada akun pengguna lain.',
            'setuju_ketentuan.accepted' => 'Anda wajib menyetujui ketentuan penyewaan RimbaCamp.',
            'setuju_ketentuan.required_without' => 'Anda wajib menyetujui ketentuan penyewaan RimbaCamp.',
        ]);

        // Validasi ulang stok ketersediaan pada rentang tanggal
        $stokTersedia = $alatCamping->hitungStokTersedia($dataValid['tanggal_sewa'], $dataValid['tanggal_kembali']);
        if ($stokTersedia < (int) $dataValid['jumlah']) {
            return back()->withInput()->with('galat', 'Stok tidak mencukupi pada tanggal yang dipilih.');
        }

        // Validasi ulang NIK ke layanan API parse1337
        $hasilNik = $layananCekNik->periksaNik($dataValid['nik']);
        if (! $hasilNik['berhasil']) {
            return back()->withInput()->withErrors(['nik' => $hasilNik['pesan']]);
        }

        $durasiHari = max(1, Carbon::parse($dataValid['tanggal_sewa'])->diffInDays(Carbon::parse($dataValid['tanggal_kembali'])));
        $subtotal = $durasiHari * (int) $dataValid['jumlah'] * (float) $alatCamping->harga_per_hari;
        $isDp = $dataValid['tipe_pembayaran'] === 'dp';
        $dpAmount = $isDp ? (int) round($subtotal * 0.5) : 0;
        $jumlahDibayar = $isDp ? $dpAmount : (int) round($subtotal);
        $remainingAmount = $isDp ? max(0, (int) round($subtotal) - $dpAmount) : 0;

        // Cegah pengiriman ganda dengan atomic lock per pengguna
        $kunciProses = Cache::lock('checkout_pelanggan_'.$pengguna->id, 10);
        if (! $kunciProses->get()) {
            return redirect()->route('pelanggan.sewa-saya')
                ->with('sukses', 'Pesanan Anda sedang diproses, mohon tunggu sebentar.');
        }

        try {
            $statusTransaksi = DB::transaction(function () use ($pengguna, $alatCamping, $dataValid, $hasilNik, $subtotal, $jumlahDibayar, $isDp, $dpAmount, $remainingAmount, $request) {
                // Cegah duplikasi pesanan identik dalam 30 detik terakhir
                $sudahAda = Penyewaan::where('user_id', $pengguna->id)
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->where('tanggal_sewa', $dataValid['tanggal_sewa'])
                    ->where('tanggal_kembali', $dataValid['tanggal_kembali'])
                    ->where('total_harga', $subtotal)
                    ->exists();

                if ($sudahAda) {
                    return 'duplikat';
                }

                // Kunci baris alat untuk mencegah race condition stok
                $alatTerkunci = AlatCamping::whereKey($alatCamping->id)->lockForUpdate()->firstOrFail();
                if ($alatTerkunci->hitungStokTersedia($dataValid['tanggal_sewa'], $dataValid['tanggal_kembali']) < (int) $dataValid['jumlah']) {
                    return 'stok_habis';
                }

                $pathBuktiBayar = $request->file('bukti_bayar')->store('bukti_bayar', 'public');
                $pathFotoKtp = $request->file('foto_ktp_jaminan')->store('ktp_jaminan', 'public');

                $pengguna->update($hasilNik['data']);

                $penyewaan = Penyewaan::create([
                    'kode_booking' => 'CMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'user_id' => $pengguna->id,
                    'payment_method_id' => $dataValid['payment_method_id'],
                    'tanggal_sewa' => $dataValid['tanggal_sewa'],
                    'tanggal_kembali' => $dataValid['tanggal_kembali'],
                    'tipe_pembayaran' => $dataValid['tipe_pembayaran'],
                    'payment_type' => $isDp ? 'dp' : 'full',
                    'payment_status' => $isDp ? 'dp_paid' : 'paid',
                    'total_harga' => $subtotal,
                    'jumlah_dibayar' => $jumlahDibayar,
                    'dp_amount' => $dpAmount,
                    'remaining_amount' => $remainingAmount,
                    'bukti_bayar' => $pathBuktiBayar,
                    'foto_ktp_jaminan' => $pathFotoKtp,
                    'status_sewa' => 'menunggu_acc',
                    'status_jaminan_ktp' => 'belum_diserahkan',
                ]);

                DetailPenyewaan::create([
                    'penyewaan_id' => $penyewaan->id,
                    'alat_id' => $alatTerkunci->id,
                    'jumlah' => (int) $dataValid['jumlah'],
                    'harga_satuan' => $alatTerkunci->harga_per_hari,
                    'subtotal' => $subtotal,
                ]);

                return 'berhasil';
            });

            if ($statusTransaksi === 'duplikat') {
                return redirect()->route('pelanggan.sewa-saya')
                    ->with('sukses', 'Pengajuan sewa sudah tercatat sebelumnya.');
            }

            if ($statusTransaksi === 'stok_habis') {
                return back()->withInput()->with('galat', 'Stok tidak mencukupi pada tanggal yang dipilih.');
            }
        } finally {
            $kunciProses->release();
        }

        return redirect()->route('pelanggan.sewa-saya')
            ->with('sukses', 'Pengajuan sewa berhasil dikirim dan sedang menunggu verifikasi Petugas.');
    }

    // Tampilkan halaman riwayat dan status sewa pelanggan
    public function daftarSewaSaya(): View
    {
        $daftarPenyewaan = Penyewaan::with(['detailPenyewaan.alat', 'petugas', 'paymentMethod'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('pelanggan.sewa-saya', compact('daftarPenyewaan'));
    }
}

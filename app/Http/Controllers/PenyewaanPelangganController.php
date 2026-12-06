<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use App\Models\DetailPenyewaan;
use App\Models\PaymentMethod;
use App\Models\Penyewaan;
use App\Services\LayananCekNik;
use App\Support\MediaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenyewaanPelangganController extends Controller
{
    // Tampilkan halaman checkout langsung untuk 1 jenis alat
    public function formCheckout(Request $request, AlatCamping $alatCamping): View|RedirectResponse
    {
        $alatCamping->load('kategori:id,nama_kategori');
        $hariIni = Carbon::today();

        try {
            $tglSewaObj = $request->filled('tanggal_sewa')
                ? Carbon::parse((string) $request->query('tanggal_sewa'))->startOfDay()
                : $hariIni->copy();
        } catch (\Throwable) {
            $tglSewaObj = $hariIni->copy();
        }

        if ($tglSewaObj->lt($hariIni)) {
            $tglSewaObj = $hariIni->copy();
        }

        try {
            $tglKembaliObj = $request->filled('tanggal_kembali')
                ? Carbon::parse((string) $request->query('tanggal_kembali'))->startOfDay()
                : $tglSewaObj->copy()->addDay();
        } catch (\Throwable) {
            $tglKembaliObj = $tglSewaObj->copy()->addDay();
        }

        if ($tglKembaliObj->lte($tglSewaObj)) {
            $tglKembaliObj = $tglSewaObj->copy()->addDay();
        }

        $tanggalSewa = $tglSewaObj->toDateString();
        $tanggalKembali = $tglKembaliObj->toDateString();
        $jumlah = max(1, (int) $request->query('jumlah', 1));

        $stokTersedia = $alatCamping->hitungStokTersedia($tanggalSewa, $tanggalKembali);
        if ($stokTersedia < $jumlah) {
            return redirect()->route('alat.detail', $alatCamping->id)
                ->with('galat', 'Stok alat tidak mencukupi pada rentang tanggal yang dipilih.');
        }

        $durasiHari = max(1, Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali)));
        $totalHarga = $durasiHari * $jumlah * (float) $alatCamping->harga_per_hari;

        $daftarItemCheckout = collect([
            (object) [
                'alat' => $alatCamping,
                'jumlah' => $jumlah,
                'stok_tersedia' => $stokTersedia,
                'subtotal' => $totalHarga,
            ],
        ]);

        return view('pelanggan.checkout', [
            'alatCamping' => $alatCamping,
            'daftarItemCheckout' => $daftarItemCheckout,
            'dariKeranjang' => false,
            'aksiForm' => route('pelanggan.checkout.simpan', $alatCamping),
            'urlKembali' => route('alat.detail', $alatCamping),
            'labelKembali' => 'Kembali ke detail alat',
            'tanggalSewa' => $tanggalSewa,
            'tanggalKembali' => $tanggalKembali,
            'jumlah' => $jumlah,
            'durasiHari' => $durasiHari,
            'totalHarga' => $totalHarga,
            'stokTersedia' => $stokTersedia,
            'daftarMetode' => $this->ambilMetodePembayaranAktif(),
        ]);
    }

    // Tampilkan halaman checkout untuk seluruh item lintas kategori di keranjang
    public function formCheckoutKeranjang(): View|RedirectResponse
    {
        $keranjang = KeranjangController::ambilKeranjangNormal();
        if (empty($keranjang['items'])) {
            return redirect()->route('keranjang.index')
                ->with('galat', 'Keranjang sewa Anda masih kosong. Pilih minimal satu alat terlebih dahulu.');
        }

        $tanggalSewa = $keranjang['tanggal_sewa'];
        $tanggalKembali = $keranjang['tanggal_kembali'];
        $durasiHari = max(1, Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali)));

        $koleksiAlat = AlatCamping::ringkasMedia()
            ->with('kategori:id,nama_kategori')
            ->whereIn('id', array_keys($keranjang['items']))
            ->get()
            ->keyBy('id');

        $stokBatch = AlatCamping::hitungStokTersediaBatch($koleksiAlat->values(), $tanggalSewa, $tanggalKembali);

        $daftarItemCheckout = collect();
        foreach ($keranjang['items'] as $alatId => $entry) {
            /** @var AlatCamping|null $alat */
            $alat = $koleksiAlat->get($alatId);
            if (! $alat) {
                continue;
            }

            $jumlah = (int) $entry['jumlah'];
            $stokTersedia = (int) ($stokBatch[$alat->id] ?? 0);
            if ($stokTersedia < $jumlah) {
                return redirect()->route('keranjang.index')
                    ->with('galat', "Stok {$alat->nama_alat} tidak mencukupi pada tanggal {$tanggalSewa} s/d {$tanggalKembali} (tersedia {$stokTersedia} unit).");
            }

            $daftarItemCheckout->push((object) [
                'alat' => $alat,
                'jumlah' => $jumlah,
                'stok_tersedia' => $stokTersedia,
                'subtotal' => $durasiHari * $jumlah * (float) $alat->harga_per_hari,
            ]);
        }

        if ($daftarItemCheckout->isEmpty()) {
            session()->forget(KeranjangController::SESSION_KEY);

            return redirect()->route('keranjang.index')
                ->with('galat', 'Keranjang sewa Anda masih kosong.');
        }

        $totalHarga = (float) $daftarItemCheckout->sum('subtotal');

        return view('pelanggan.checkout', [
            'alatCamping' => $daftarItemCheckout->first()->alat,
            'daftarItemCheckout' => $daftarItemCheckout,
            'dariKeranjang' => true,
            'aksiForm' => route('pelanggan.checkout-keranjang.simpan'),
            'urlKembali' => route('keranjang.index'),
            'labelKembali' => 'Kembali ke keranjang sewa',
            'tanggalSewa' => $tanggalSewa,
            'tanggalKembali' => $tanggalKembali,
            'jumlah' => (int) $daftarItemCheckout->sum('jumlah'),
            'durasiHari' => $durasiHari,
            'totalHarga' => $totalHarga,
            'stokTersedia' => null,
            'daftarMetode' => $this->ambilMetodePembayaranAktif(),
        ]);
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

    // Simpan transaksi penyewaan langsung (1 jenis alat)
    public function simpanCheckout(Request $request, AlatCamping $alatCamping, LayananCekNik $layananCekNik): RedirectResponse
    {
        $dataDasar = $request->validate([
            'tanggal_sewa' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        return $this->prosesSimpanCheckout(
            $request,
            [$alatCamping->id => (int) $dataDasar['jumlah']],
            $dataDasar['tanggal_sewa'],
            $dataDasar['tanggal_kembali'],
            $layananCekNik,
            false
        );
    }

    // Simpan transaksi penyewaan multi-item & multi-kategori dari keranjang
    public function simpanCheckoutKeranjang(Request $request, LayananCekNik $layananCekNik): RedirectResponse
    {
        $keranjang = KeranjangController::ambilKeranjangNormal();
        if (empty($keranjang['items'])) {
            return redirect()->route('keranjang.index')
                ->with('galat', 'Keranjang sewa Anda masih kosong.');
        }

        $itemPermintaan = collect($keranjang['items'])
            ->mapWithKeys(fn ($item, $alatId) => [(int) $alatId => (int) $item['jumlah']])
            ->all();

        return $this->prosesSimpanCheckout(
            $request,
            $itemPermintaan,
            $keranjang['tanggal_sewa'],
            $keranjang['tanggal_kembali'],
            $layananCekNik,
            true
        );
    }

    // Tampilkan halaman riwayat dan status sewa pelanggan (tanpa menarik kolom Base64)
    public function daftarSewaSaya(): View
    {
        $userId = Auth::id();

        $daftarPenyewaan = Penyewaan::tanpaMedia()
            ->with([
                'detailPenyewaan.alat:id,kategori_id,nama_alat',
                'detailPenyewaan.alat.kategori:id,nama_kategori',
                'petugas:id,nama_lengkap',
                'paymentMethod:id,name',
                'denda:id,penyewaan_id,jenis_denda,keterangan,nominal_denda,status_bayar',
            ])
            ->where('user_id', $userId)
            ->latest()
            ->paginate(10);

        $hitunganStatus = Penyewaan::where('user_id', $userId)
            ->selectRaw('status_sewa, COUNT(*) as total')
            ->groupBy('status_sewa')
            ->pluck('total', 'status_sewa');

        $ringkasanSewa = [
            'total' => (int) $hitunganStatus->sum(),
            'berjalan' => (int) (($hitunganStatus['menunggu_acc'] ?? 0) + ($hitunganStatus['siap_diambil'] ?? 0) + ($hitunganStatus['sedang_disewa'] ?? 0)),
            'selesai' => (int) ($hitunganStatus['selesai'] ?? 0),
        ];

        return view('pelanggan.sewa-saya', compact('daftarPenyewaan', 'ringkasanSewa'));
    }

    private function ambilMetodePembayaranAktif(): Collection
    {
        $daftarMetode = PaymentMethod::ringkasMedia()
            ->aktif()
            ->where('type', '!=', 'cash')
            ->orderBy('id')
            ->get();

        if ($daftarMetode->isEmpty()) {
            $daftarMetode = PaymentMethod::ringkasMedia()->aktif()->orderBy('id')->get();
        }

        return $daftarMetode;
    }

    private function prosesSimpanCheckout(
        Request $request,
        array $itemPermintaan,
        string $tanggalSewa,
        string $tanggalKembali,
        LayananCekNik $layananCekNik,
        bool $hapusKeranjang
    ): RedirectResponse {
        $pengguna = Auth::user();

        $dataValid = $request->validate([
            'tipe_pembayaran' => ['required', Rule::in(['dp', 'lunas'])],
            'payment_method_id' => [
                'required',
                Rule::exists('payment_methods', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('users', 'nik')->ignore($pengguna->id),
            ],
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'foto_ktp_jaminan' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'setuju_ketentuan' => ['required_without:setuju_ambil_di_toko', 'accepted'],
        ], [
            'payment_method_id.required' => 'Silakan pilih metode pembayaran.',
            'payment_method_id.exists' => 'Metode pembayaran yang dipilih tidak valid atau sudah nonaktif.',
            'nik.digits' => 'NIK wajib berjumlah tepat 16 digit angka.',
            'nik.unique' => 'NIK tersebut sudah terdaftar pada akun pengguna lain.',
            'setuju_ketentuan.accepted' => 'Anda wajib menyetujui ketentuan penyewaan RimbaCamp.',
            'setuju_ketentuan.required_without' => 'Anda wajib menyetujui ketentuan penyewaan RimbaCamp.',
        ]);

        // Validasi ulang NIK ke layanan API parse1337
        $hasilNik = $layananCekNik->periksaNik($dataValid['nik']);
        if (! $hasilNik['berhasil']) {
            return back()->withInput()->withErrors(['nik' => $hasilNik['pesan']]);
        }

        $durasiHari = max(1, Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali)));

        // Cegah pengiriman ganda dengan atomic lock per pengguna (aman bila cache driver tidak mendukung lock)
        $kunciProses = null;
        try {
            $kunciProses = Cache::lock('checkout_pelanggan_'.$pengguna->id, 10);
            if (! $kunciProses->get()) {
                return redirect()->route('pelanggan.sewa-saya')
                    ->with('sukses', 'Pesanan Anda sedang diproses, mohon tunggu sebentar.');
            }
        } catch (\Throwable) {
            $kunciProses = null;
        }

        try {
            $hasilTransaksi = DB::transaction(function () use (
                $pengguna,
                $itemPermintaan,
                $tanggalSewa,
                $tanggalKembali,
                $durasiHari,
                $dataValid,
                $hasilNik,
                $request
            ) {
                $alatIds = collect($itemPermintaan)->keys()->sort()->values()->all();
                $daftarAlatTerkunci = AlatCamping::whereIn('id', $alatIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $totalHarga = 0;
                $barisDetail = [];

                foreach ($itemPermintaan as $alatId => $qtyDiminta) {
                    /** @var AlatCamping|null $alat */
                    $alat = $daftarAlatTerkunci->get($alatId);
                    if (! $alat) {
                        return ['status' => 'alat_tidak_ditemukan'];
                    }

                    $stokTersedia = $alat->hitungStokTersedia($tanggalSewa, $tanggalKembali);
                    if ($stokTersedia < $qtyDiminta) {
                        return [
                            'status' => 'stok_habis',
                            'nama_alat' => $alat->nama_alat,
                            'stok_tersedia' => $stokTersedia,
                        ];
                    }

                    $subtotalItem = $durasiHari * $qtyDiminta * (float) $alat->harga_per_hari;
                    $totalHarga += $subtotalItem;

                    $barisDetail[] = [
                        'alat_id' => $alat->id,
                        'jumlah' => $qtyDiminta,
                        'harga_satuan' => $alat->harga_per_hari,
                        'subtotal' => $subtotalItem,
                    ];
                }

                $totalBulat = (int) round($totalHarga);

                // Cegah duplikasi pesanan identik dalam 30 detik terakhir
                $sudahAda = Penyewaan::where('user_id', $pengguna->id)
                    ->where('created_at', '>=', now()->subSeconds(30))
                    ->where('tanggal_sewa', $tanggalSewa)
                    ->where('tanggal_kembali', $tanggalKembali)
                    ->where('total_harga', $totalBulat)
                    ->exists();

                if ($sudahAda) {
                    return ['status' => 'duplikat'];
                }

                $isDp = $dataValid['tipe_pembayaran'] === 'dp';
                $dpAmount = $isDp ? (int) round($totalBulat * 0.5) : 0;
                $jumlahDibayar = $isDp ? $dpAmount : $totalBulat;
                $remainingAmount = $isDp ? max(0, $totalBulat - $dpAmount) : 0;

                $pathBuktiBayar = MediaHelper::toDataUri($request->file('bukti_bayar'));
                $pathFotoKtp = MediaHelper::toDataUri($request->file('foto_ktp_jaminan'));

                $dataNikBersih = collect($hasilNik['data'])
                    ->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)
                    ->all();
                $pengguna->update($dataNikBersih);

                $penyewaan = Penyewaan::create([
                    'kode_booking' => 'CMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'user_id' => $pengguna->id,
                    'payment_method_id' => (int) $dataValid['payment_method_id'],
                    'tanggal_sewa' => $tanggalSewa,
                    'tanggal_kembali' => $tanggalKembali,
                    'tipe_pembayaran' => $dataValid['tipe_pembayaran'],
                    'payment_type' => $isDp ? 'dp' : 'full',
                    'payment_status' => $isDp ? 'dp_paid' : 'paid',
                    'total_harga' => $totalBulat,
                    'jumlah_dibayar' => $jumlahDibayar,
                    'dp_amount' => $dpAmount,
                    'remaining_amount' => $remainingAmount,
                    'bukti_bayar' => $pathBuktiBayar,
                    'foto_ktp_jaminan' => $pathFotoKtp,
                    'status_sewa' => 'menunggu_acc',
                    'is_offline' => false,
                    'status_jaminan_ktp' => 'belum_diserahkan',
                    'ktp_physical_match' => false,
                ]);

                foreach ($barisDetail as $baris) {
                    DetailPenyewaan::create([
                        'penyewaan_id' => $penyewaan->id,
                        'alat_id' => $baris['alat_id'],
                        'jumlah' => $baris['jumlah'],
                        'harga_satuan' => $baris['harga_satuan'],
                        'subtotal' => $baris['subtotal'],
                    ]);
                }

                return ['status' => 'berhasil'];
            });

            if ($hasilTransaksi['status'] === 'duplikat') {
                return redirect()->route('pelanggan.sewa-saya')
                    ->with('sukses', 'Pengajuan sewa sudah tercatat sebelumnya.');
            }

            if ($hasilTransaksi['status'] === 'alat_tidak_ditemukan') {
                return back()->withInput()->with('galat', 'Salah satu alat pada pesanan tidak ditemukan.');
            }

            if ($hasilTransaksi['status'] === 'stok_habis') {
                return back()->withInput()->with('galat', "Stok {$hasilTransaksi['nama_alat']} tidak mencukupi pada tanggal yang dipilih (tersisa {$hasilTransaksi['stok_tersedia']} unit).");
            }

            if ($hapusKeranjang) {
                session()->forget(KeranjangController::SESSION_KEY);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Gagal memproses checkout pelanggan', [
                'user_id' => $pengguna->id,
                'galat' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except(['bukti_bayar', 'foto_ktp_jaminan']))
                ->with('galat', 'Terjadi kendala saat menyimpan pengajuan sewa Anda. Pastikan foto KTP & bukti bayar valid lalu coba kembali.');
        } finally {
            try {
                $kunciProses?->release();
            } catch (\Throwable) {
                // Abaikan error pelepasan lock
            }
        }

        return redirect()->route('pelanggan.sewa-saya')
            ->with('sukses', 'Pengajuan sewa berhasil dikirim dan sedang menunggu verifikasi Petugas.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use App\Models\DetailPenyewaan;
use App\Models\PaymentMethod;
use App\Models\Penyewaan;
use App\Models\User;
use App\Support\MediaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfflineRentalController extends Controller
{
    // Tampilkan formulir input pesanan offline (walk-in) untuk petugas dan admin
    public function create(): View
    {
        $hariIni = Carbon::today()->toDateString();
        $besok = Carbon::tomorrow()->toDateString();

        $daftarPelanggan = User::where('peran', 'pelanggan')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'email', 'no_hp', 'nik']);

        $semuaAlat = AlatCamping::ringkasMedia()
            ->with('kategori:id,nama_kategori')
            ->where('stok_total', '>', 0)
            ->orderBy('nama_alat')
            ->get();

        $stokBatch = AlatCamping::hitungStokTersediaBatch($semuaAlat, $hariIni, $besok);

        $daftarAlat = $semuaAlat
            ->map(function (AlatCamping $alat) use ($stokBatch) {
                $alat->stok_tersedia = (int) ($stokBatch[$alat->id] ?? 0);

                return $alat;
            })
            ->filter(fn (AlatCamping $alat) => $alat->stok_tersedia > 0)
            ->values();

        $daftarMetode = PaymentMethod::aktif()
            ->select(['id', 'name', 'type'])
            ->orderBy('id')
            ->get();

        return view('petugas.pesanan-offline', compact(
            'daftarPelanggan',
            'daftarAlat',
            'daftarMetode',
            'hariIni',
            'besok'
        ));
    }

    // Endpoint JSON untuk memperbarui sisa stok alat ketika tanggal sewa berubah
    public function cekStokTanggal(Request $request): JsonResponse
    {
        $dataValid = $request->validate([
            'tanggal_sewa' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
        ], [
            'tanggal_sewa.after_or_equal' => 'Tanggal ambil tidak boleh sebelum hari ini.',
            'tanggal_kembali.after' => 'Tanggal kembali harus setelah tanggal ambil.',
        ]);

        $daftarAlat = AlatCamping::select(['id', 'stok_total'])
            ->where('stok_total', '>', 0)
            ->get();

        $stokPerAlat = AlatCamping::hitungStokTersediaBatch(
            $daftarAlat,
            $dataValid['tanggal_sewa'],
            $dataValid['tanggal_kembali']
        );

        return response()->json(['stok' => $stokPerAlat]);
    }

    // Simpan pesanan offline (walk-in) secara atomik dengan lockForUpdate
    public function store(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'mode_pelanggan' => ['required', Rule::in(['terdaftar', 'baru'])],
            'user_id' => ['nullable', 'required_if:mode_pelanggan,terdaftar', 'exists:users,id'],
            'nama_lengkap' => ['nullable', 'required_if:mode_pelanggan,baru', 'string', 'max:150'],
            'nik' => ['nullable', 'required_if:mode_pelanggan,baru', 'digits:16'],
            'no_hp' => ['nullable', 'required_if:mode_pelanggan,baru', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'tanggal_sewa' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.alat_id' => ['required', 'integer', 'exists:alat_camping,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'payment_method_id' => [
                'required',
                Rule::exists('payment_methods', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'tipe_pembayaran' => ['required', Rule::in(['lunas', 'dp'])],
            'dp_amount' => ['nullable', 'integer', 'min:1'],
            'status_awal' => ['required', Rule::in(['sedang_disewa', 'siap_diambil'])],
            'ktp_physical_match' => ['nullable', 'boolean'],
            'foto_ktp_jaminan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'bukti_bayar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ], [
            'user_id.required_if' => 'Silakan pilih pelanggan terdaftar.',
            'nama_lengkap.required_if' => 'Nama lengkap penyewa wajib diisi.',
            'nik.required_if' => 'NIK 16 digit wajib diisi.',
            'nik.digits' => 'NIK wajib terdiri dari tepat 16 digit angka.',
            'no_hp.required_if' => 'Nomor HP / WhatsApp penyewa wajib diisi.',
            'tanggal_sewa.after_or_equal' => 'Tanggal ambil tidak boleh sebelum hari ini.',
            'tanggal_kembali.after' => 'Tanggal kembali harus setelah tanggal ambil (minimal H+1, tidak boleh di tanggal yang sama).',
            'items.required' => 'Pilih minimal satu alat camping yang akan disewa.',
            'payment_method_id.required' => 'Metode pembayaran wajib dipilih.',
            'foto_ktp_jaminan.image' => 'Foto KTP harus berupa gambar (JPG, PNG, atau WEBP).',
            'bukti_bayar.image' => 'Bukti pembayaran harus berupa gambar (JPG, PNG, atau WEBP).',
        ]);

        $ktpMatch = $request->boolean('ktp_physical_match');
        if (! $ktpMatch && ! $request->hasFile('foto_ktp_jaminan')) {
            throw ValidationException::withMessages([
                'ktp_physical_match' => 'Centang konfirmasi KTP asli sudah diverifikasi atau unggah foto KTP penyewa.',
            ]);
        }

        $metodePembayaran = PaymentMethod::findOrFail($dataValid['payment_method_id']);
        $durasiHari = max(1, Carbon::parse($dataValid['tanggal_sewa'])->diffInDays(Carbon::parse($dataValid['tanggal_kembali'])));

        // Gabungkan jumlah per alat_id agar pengecekan stok tetap akurat walau ada baris alat yang sama
        $itemTergabung = collect($dataValid['items'])
            ->groupBy('alat_id')
            ->map(fn ($grup) => (int) $grup->sum('jumlah'));

        try {
            $penyewaan = DB::transaction(function () use ($request, $dataValid, $itemTergabung, $durasiHari, $metodePembayaran, $ktpMatch) {
            $alatIds = $itemTergabung->keys()->sort()->values()->all();
            $daftarAlatTerkunci = AlatCamping::whereIn('id', $alatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalHarga = 0;
            $barisDetail = [];

            foreach ($itemTergabung as $alatId => $qtyDiminta) {
                /** @var AlatCamping|null $alat */
                $alat = $daftarAlatTerkunci->get($alatId);
                if (! $alat) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu alat yang dipilih tidak ditemukan.',
                    ]);
                }

                $stokTersedia = $alat->hitungStokTersedia($dataValid['tanggal_sewa'], $dataValid['tanggal_kembali']);
                if ($stokTersedia < $qtyDiminta) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$alat->nama_alat} tidak mencukupi pada tanggal tersebut (tersedia {$stokTersedia} unit).",
                    ]);
                }

                $subtotal = $durasiHari * $qtyDiminta * (float) $alat->harga_per_hari;
                $totalHarga += $subtotal;

                $barisDetail[] = [
                    'alat_id' => $alat->id,
                    'jumlah' => $qtyDiminta,
                    'harga_satuan' => $alat->harga_per_hari,
                    'subtotal' => $subtotal,
                ];
            }

            $totalBulat = (int) round($totalHarga);
            $isDp = $dataValid['tipe_pembayaran'] === 'dp';

            if ($isDp) {
                $dpAmount = (int) ($dataValid['dp_amount'] ?? round($totalBulat * 0.5));
                if ($dpAmount <= 0 || $dpAmount >= $totalBulat) {
                    throw ValidationException::withMessages([
                        'dp_amount' => 'Nominal DP harus lebih dari Rp 0 dan lebih kecil dari total biaya sewa.',
                    ]);
                }
                $remainingAmount = $totalBulat - $dpAmount;
                $jumlahDibayar = $dpAmount;
            } else {
                $dpAmount = 0;
                $remainingAmount = 0;
                $jumlahDibayar = $totalBulat;
            }

            $pelanggan = $this->selesaikanAkunPelanggan($dataValid);

            $pathBukti = $request->hasFile('bukti_bayar')
                ? MediaHelper::toDataUri($request->file('bukti_bayar'))
                : null;
            $pathFotoKtp = $request->hasFile('foto_ktp_jaminan')
                ? MediaHelper::toDataUri($request->file('foto_ktp_jaminan'))
                : null;

            $sedangDisewa = $dataValid['status_awal'] === 'sedang_disewa';

            $transaksi = Penyewaan::create([
                'kode_booking' => 'CMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'user_id' => $pelanggan->id,
                'petugas_id' => Auth::id(),
                'created_by' => Auth::id(),
                'payment_method_id' => $metodePembayaran->id,
                'tanggal_sewa' => $dataValid['tanggal_sewa'],
                'tanggal_kembali' => $dataValid['tanggal_kembali'],
                'pickup_at' => $sedangDisewa ? now() : null,
                'tipe_pembayaran' => $dataValid['tipe_pembayaran'],
                'payment_type' => $isDp ? 'dp' : 'full',
                'payment_status' => $isDp ? 'dp_paid' : 'paid',
                'total_harga' => $totalBulat,
                'jumlah_dibayar' => $jumlahDibayar,
                'dp_amount' => $dpAmount,
                'remaining_amount' => $remainingAmount,
                'bukti_bayar' => $pathBukti,
                'foto_ktp_jaminan' => $pathFotoKtp,
                'status_sewa' => $dataValid['status_awal'],
                'is_offline' => true,
                'status_jaminan_ktp' => ($sedangDisewa && $ktpMatch) ? 'ditahan_di_toko' : 'belum_diserahkan',
                'ktp_physical_match' => $ktpMatch,
                'ktp_status' => $ktpMatch ? 'verified' : 'pending',
            ]);

            foreach ($barisDetail as $baris) {
                DetailPenyewaan::create([
                    'penyewaan_id' => $transaksi->id,
                    'alat_id' => $baris['alat_id'],
                    'jumlah' => $baris['jumlah'],
                    'harga_satuan' => $baris['harga_satuan'],
                    'subtotal' => $baris['subtotal'],
                ]);
            }

                return $transaksi;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Gagal mencatat pesanan offline', [
                'petugas_id' => Auth::id(),
                'galat' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except(['bukti_bayar', 'foto_ktp_jaminan']))
                ->with('galat', 'Terjadi kendala saat menyimpan pesanan offline. Silakan periksa kembali isian lalu coba lagi.');
        }

        return redirect()->route('petugas.verifikasi.detail', $penyewaan->id)
            ->with('sukses', "Pesanan offline {$penyewaan->kode_booking} berhasil dicatat.");
    }

    private function selesaikanAkunPelanggan(array $dataValid): User
    {
        if ($dataValid['mode_pelanggan'] === 'terdaftar') {
            return User::findOrFail($dataValid['user_id']);
        }

        $nik = $dataValid['nik'];
        $akunTersedia = User::where('nik', $nik)->first();
        if ($akunTersedia) {
            if (empty($akunTersedia->no_hp) && ! empty($dataValid['no_hp'])) {
                $akunTersedia->update(['no_hp' => $dataValid['no_hp']]);
            }

            return $akunTersedia;
        }

        $email = ! empty($dataValid['email'])
            ? strtolower($dataValid['email'])
            : "walkin_{$nik}@rimbacamp.local";

        if (User::where('email', $email)->exists()) {
            $email = 'walkin_'.$nik.'_'.strtolower(Str::random(4)).'@rimbacamp.local';
        }

        return User::create([
            'nama_lengkap' => $dataValid['nama_lengkap'],
            'email' => $email,
            'no_hp' => $dataValid['no_hp'],
            'nik' => $nik,
            'peran' => 'pelanggan',
            'password' => Hash::make(Str::random(16)),
        ]);
    }
}

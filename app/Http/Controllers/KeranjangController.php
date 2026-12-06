<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public const SESSION_KEY = 'keranjang_sewa';

    // Ambil state keranjang dari sesi dengan tanggal yang sudah dinormalisasi
    public static function ambilKeranjangNormal(): array
    {
        $keranjang = session(self::SESSION_KEY, []);
        $hariIni = Carbon::today();

        try {
            $tanggalSewa = ! empty($keranjang['tanggal_sewa'])
                ? Carbon::parse((string) $keranjang['tanggal_sewa'])->startOfDay()
                : $hariIni->copy();
        } catch (\Throwable) {
            $tanggalSewa = $hariIni->copy();
        }

        if ($tanggalSewa->lt($hariIni)) {
            $tanggalSewa = $hariIni->copy();
        }

        try {
            $tanggalKembali = ! empty($keranjang['tanggal_kembali'])
                ? Carbon::parse((string) $keranjang['tanggal_kembali'])->startOfDay()
                : $tanggalSewa->copy()->addDay();
        } catch (\Throwable) {
            $tanggalKembali = $tanggalSewa->copy()->addDay();
        }

        if ($tanggalKembali->lte($tanggalSewa)) {
            $tanggalKembali = $tanggalSewa->copy()->addDay();
        }

        $items = [];
        foreach (($keranjang['items'] ?? []) as $alatId => $item) {
            $id = (int) ($item['alat_id'] ?? $alatId);
            $jumlah = (int) ($item['jumlah'] ?? 0);

            if ($id > 0 && $jumlah > 0) {
                $items[$id] = [
                    'alat_id' => $id,
                    'jumlah' => $jumlah,
                ];
            }
        }

        return [
            'tanggal_sewa' => $tanggalSewa->toDateString(),
            'tanggal_kembali' => $tanggalKembali->toDateString(),
            'items' => $items,
        ];
    }

    // Hitung total unit alat yang ada di keranjang saat ini
    public static function totalUnit(): int
    {
        $items = session(self::SESSION_KEY.'.items', []);

        return (int) collect($items)->sum(fn ($item) => (int) ($item['jumlah'] ?? 0));
    }

    // Tampilkan halaman keranjang penyewaan multi-produk & multi-kategori
    public function indeks(): View
    {
        $keranjang = self::ambilKeranjangNormal();
        $tanggalSewa = $keranjang['tanggal_sewa'];
        $tanggalKembali = $keranjang['tanggal_kembali'];
        $durasiHari = max(1, Carbon::parse($tanggalSewa)->diffInDays(Carbon::parse($tanggalKembali)));

        $alatIds = array_keys($keranjang['items']);
        $koleksiAlat = AlatCamping::ringkasMedia()
            ->with('kategori:id,nama_kategori')
            ->whereIn('id', $alatIds)
            ->get()
            ->keyBy('id');

        $stokBatch = AlatCamping::hitungStokTersediaBatch($koleksiAlat->values(), $tanggalSewa, $tanggalKembali);

        $itemTersimpan = [];
        $daftarItem = collect();

        foreach ($keranjang['items'] as $alatId => $entry) {
            /** @var AlatCamping|null $alat */
            $alat = $koleksiAlat->get($alatId);
            if (! $alat) {
                continue;
            }

            $jumlah = (int) $entry['jumlah'];
            $stokTersedia = (int) ($stokBatch[$alat->id] ?? 0);
            $subtotal = $durasiHari * $jumlah * (float) $alat->harga_per_hari;

            $itemTersimpan[$alatId] = $entry;
            $daftarItem->push((object) [
                'alat' => $alat,
                'jumlah' => $jumlah,
                'stok_tersedia' => $stokTersedia,
                'stok_cukup' => $stokTersedia >= $jumlah,
                'subtotal' => $subtotal,
            ]);
        }

        // Bersihkan item yang sudah terhapus di database bila ada
        if (count($itemTersimpan) !== count($keranjang['items'])) {
            $keranjang['items'] = $itemTersimpan;
            session([self::SESSION_KEY => $keranjang]);
        }

        $totalHarga = (float) $daftarItem->sum('subtotal');
        $semuaStokCukup = $daftarItem->isNotEmpty() && ! $daftarItem->contains('stok_cukup', false);

        return view('pelanggan.keranjang', compact(
            'daftarItem',
            'tanggalSewa',
            'tanggalKembali',
            'durasiHari',
            'totalHarga',
            'semuaStokCukup'
        ));
    }

    // Tambahkan produk (dari kategori mana pun) ke keranjang menggunakan kunci alat_id
    public function tambah(Request $request, AlatCamping $alatCamping): RedirectResponse|JsonResponse
    {
        $inginJson = $request->expectsJson() || $request->ajax();

        if (Auth::check() && in_array(Auth::user()->peran, ['admin', 'petugas'], true)) {
            $pesan = 'Keranjang penyewaan hanya tersedia untuk akun pelanggan.';

            if ($inginJson) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                    'cart_count' => self::totalUnit(),
                ], 422);
            }

            return back()->with('galat', $pesan);
        }

        $validator = Validator::make($request->all(), [
            'jumlah' => ['nullable', 'integer', 'min:1'],
            'tanggal_sewa' => ['nullable', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['nullable', 'date', 'after:tanggal_sewa'],
        ], [
            'tanggal_sewa.after_or_equal' => 'Tanggal ambil minimal adalah hari ini.',
            'tanggal_kembali.after' => 'Tanggal kembali harus setelah tanggal ambil.',
        ]);

        if ($validator->fails()) {
            if ($inginJson) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                    'cart_count' => self::totalUnit(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $dataValid = $validator->validated();
        $keranjang = self::ambilKeranjangNormal();

        $tanggalSewa = $dataValid['tanggal_sewa'] ?? $keranjang['tanggal_sewa'];
        $tanggalKembali = $dataValid['tanggal_kembali'] ?? $keranjang['tanggal_kembali'];

        if (Carbon::parse($tanggalKembali)->lte(Carbon::parse($tanggalSewa))) {
            $tanggalKembali = Carbon::parse($tanggalSewa)->addDay()->toDateString();
        }

        $jumlahTambah = (int) ($dataValid['jumlah'] ?? 1);
        $jumlahSekarang = (int) ($keranjang['items'][$alatCamping->id]['jumlah'] ?? 0);
        $jumlahBaru = $jumlahSekarang + $jumlahTambah;

        $stokTersedia = $alatCamping->hitungStokTersedia($tanggalSewa, $tanggalKembali);
        if ($stokTersedia < $jumlahBaru) {
            $pesanStok = "Stok {$alatCamping->nama_alat} tidak mencukupi pada tanggal {$tanggalSewa} s/d {$tanggalKembali} (tersedia {$stokTersedia} unit).";

            if ($inginJson) {
                return response()->json([
                    'success' => false,
                    'message' => $pesanStok,
                    'cart_count' => self::totalUnit(),
                ], 422);
            }

            return back()->with('galat', $pesanStok);
        }

        $keranjang['tanggal_sewa'] = $tanggalSewa;
        $keranjang['tanggal_kembali'] = $tanggalKembali;
        $keranjang['items'][$alatCamping->id] = [
            'alat_id' => $alatCamping->id,
            'jumlah' => $jumlahBaru,
        ];

        session([self::SESSION_KEY => $keranjang]);

        $totalUnitTerbaru = self::totalUnit();

        if ($inginJson) {
            $payload = [
                'success' => true,
                'message' => "{$alatCamping->nama_alat} ditambahkan ke keranjang ({$jumlahBaru} unit).",
                'cart_count' => $totalUnitTerbaru,
            ];

            if ($request->boolean('ke_keranjang')) {
                $payload['redirect_url'] = route('keranjang.index');
            }

            return response()->json($payload);
        }

        if ($request->boolean('ke_keranjang')) {
            return redirect()->route('keranjang.index')
                ->with('sukses', "{$alatCamping->nama_alat} berhasil ditambahkan ke keranjang.");
        }

        return back()->with('sukses', "{$alatCamping->nama_alat} ditambahkan ke keranjang ({$jumlahBaru} unit). Anda dapat menambah produk dari kategori lain atau lanjut ke keranjang.");
    }

    // Perbarui jadwal sewa dan jumlah unit item di keranjang
    public function perbarui(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'tanggal_sewa' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_sewa'],
            'jumlah' => ['nullable', 'array'],
            'jumlah.*' => ['required', 'integer', 'min:1'],
        ], [
            'tanggal_sewa.after_or_equal' => 'Tanggal ambil minimal adalah hari ini.',
            'tanggal_kembali.after' => 'Tanggal kembali harus setelah tanggal ambil.',
            'jumlah.*.min' => 'Jumlah unit minimal 1.',
        ]);

        $keranjang = self::ambilKeranjangNormal();
        $jumlahInput = $dataValid['jumlah'] ?? [];
        $koleksiAlat = AlatCamping::whereIn('id', array_keys($keranjang['items']))->get()->keyBy('id');

        $itemsBaru = [];
        foreach ($keranjang['items'] as $alatId => $entry) {
            /** @var AlatCamping|null $alat */
            $alat = $koleksiAlat->get($alatId);
            if (! $alat) {
                continue;
            }

            $qty = isset($jumlahInput[$alatId]) ? (int) $jumlahInput[$alatId] : (int) $entry['jumlah'];
            $stokTersedia = $alat->hitungStokTersedia($dataValid['tanggal_sewa'], $dataValid['tanggal_kembali']);

            if ($stokTersedia < $qty) {
                return back()->withInput()->with('galat', "Stok {$alat->nama_alat} tidak mencukupi pada tanggal yang dipilih (tersedia {$stokTersedia} unit).");
            }

            $itemsBaru[$alatId] = [
                'alat_id' => $alatId,
                'jumlah' => $qty,
            ];
        }

        session([
            self::SESSION_KEY => [
                'tanggal_sewa' => $dataValid['tanggal_sewa'],
                'tanggal_kembali' => $dataValid['tanggal_kembali'],
                'items' => $itemsBaru,
            ],
        ]);

        return redirect()->route('keranjang.index')
            ->with('sukses', 'Jadwal sewa dan jumlah unit di keranjang berhasil diperbarui.');
    }

    // Hapus satu item dari keranjang
    public function hapus(AlatCamping $alatCamping): RedirectResponse
    {
        $keranjang = self::ambilKeranjangNormal();
        unset($keranjang['items'][$alatCamping->id]);

        if (empty($keranjang['items'])) {
            session()->forget(self::SESSION_KEY);
        } else {
            session([self::SESSION_KEY => $keranjang]);
        }

        return redirect()->route('keranjang.index')
            ->with('sukses', "{$alatCamping->nama_alat} dihapus dari keranjang.");
    }

    // Kosongkan seluruh isi keranjang
    public function kosongkan(): RedirectResponse
    {
        session()->forget(self::SESSION_KEY);

        return redirect()->route('keranjang.index')
            ->with('sukses', 'Keranjang sewa telah dikosongkan.');
    }
}

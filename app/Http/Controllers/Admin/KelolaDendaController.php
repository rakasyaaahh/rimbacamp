<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Models\Penyewaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaDendaController extends Controller
{
    // Tampilkan daftar denda beserta data nilai taksiran alat per transaksi
    public function indeks(): View
    {
        $daftarDenda = Denda::with('penyewaan.pelanggan')->latest()->get();
        $daftarPenyewaan = Penyewaan::with(['pelanggan', 'detailPenyewaan'])
            ->whereIn('status_sewa', ['sedang_disewa', 'selesai', 'siap_diambil'])
            ->latest()
            ->get()
            ->map(function (Penyewaan $sewa) {
                $sewa->tarif_harian_unit = Denda::hitungTarifHarian($sewa);
                $sewa->nilai_taksiran_unit = Denda::hitungNilaiUnit($sewa);

                return $sewa;
            });

        $skalaKerusakan = collect(Denda::SKALA_KERUSAKAN)->except(0);

        return view('admin.denda.index', compact('daftarDenda', 'daftarPenyewaan', 'skalaKerusakan'));
    }

    // Simpan catatan denda baru
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'penyewaan_id' => ['required', 'exists:penyewaan,id'],
            'jenis_denda' => ['required', Rule::in(['keterlambatan', 'kerusakan'])],
            'keterangan' => ['required', 'string', 'max:255'],
            'nominal_denda' => ['required', 'numeric', 'min:0'],
            'status_bayar' => ['required', Rule::in(['belum_lunas', 'lunas'])],
        ]);

        Denda::create($dataValid);

        return redirect()->route('admin.denda.index')->with('sukses', 'Data denda berhasil dicatat.');
    }

    // Perbarui catatan denda
    public function perbarui(Request $request, Denda $denda): RedirectResponse
    {
        $dataValid = $request->validate([
            'penyewaan_id' => ['required', 'exists:penyewaan,id'],
            'jenis_denda' => ['required', Rule::in(['keterlambatan', 'kerusakan'])],
            'keterangan' => ['required', 'string', 'max:255'],
            'nominal_denda' => ['required', 'numeric', 'min:0'],
            'status_bayar' => ['required', Rule::in(['belum_lunas', 'lunas'])],
        ]);

        $denda->update($dataValid);

        return redirect()->route('admin.denda.index')->with('sukses', 'Data denda berhasil diperbarui.');
    }

    // Tandai denda menjadi lunas
    public function lunasi(Denda $denda): RedirectResponse
    {
        $denda->update(['status_bayar' => 'lunas']);

        return redirect()->route('admin.denda.index')->with('sukses', 'Status denda berhasil ditandai lunas.');
    }

    // Hapus catatan denda
    public function hapus(Denda $denda): RedirectResponse
    {
        $denda->delete();

        return redirect()->route('admin.denda.index')->with('sukses', 'Data denda berhasil dihapus.');
    }
}

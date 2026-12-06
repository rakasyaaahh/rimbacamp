<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Models\Pengaturan;
use App\Models\Penyewaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaDendaController extends Controller
{
    // Tampilkan daftar denda beserta data nilai taksiran alat per transaksi (tanpa menarik kolom Base64)
    public function indeks(Request $request): View
    {
        $jenisQuery = $request->query('jenis_denda');
        $jenisDendaFilter = is_string($jenisQuery) && in_array($jenisQuery, ['keterlambatan', 'kerusakan'], true)
            ? $jenisQuery
            : null;

        $daftarDenda = Denda::with([
            'penyewaan' => fn ($q) => $q->select(['id', 'kode_booking', 'user_id'])->with('pelanggan:id,nama_lengkap'),
        ])
            ->when($jenisDendaFilter, fn ($q) => $q->where('jenis_denda', $jenisDendaFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $daftarPenyewaan = Penyewaan::query()
            ->select(['id', 'kode_booking', 'user_id', 'status_sewa', 'created_at'])
            ->with(['pelanggan:id,nama_lengkap', 'detailPenyewaan:id,penyewaan_id,harga_satuan,jumlah'])
            ->whereIn('status_sewa', ['sedang_disewa', 'selesai', 'siap_diambil'])
            ->latest()
            ->get()
            ->map(function (Penyewaan $sewa) {
                $sewa->tarif_harian_unit = Denda::hitungTarifTelatPerHari($sewa);
                $sewa->nilai_taksiran_unit = Denda::hitungNilaiUnit($sewa);

                return $sewa;
            });

        $skalaKerusakan = collect(Denda::SKALA_KERUSAKAN)->except(0);
        $aturanKeterlambatan = Denda::ambilAturanKeterlambatan();

        return view('admin.denda.index', compact(
            'daftarDenda',
            'daftarPenyewaan',
            'skalaKerusakan',
            'aturanKeterlambatan',
            'jenisDendaFilter'
        ));
    }

    // Simpan pengaturan tarif denda keterlambatan per hari
    public function perbaruiAturan(Request $request): RedirectResponse
    {
        $dataValid = $request->validate([
            'denda_telat_mode' => ['required', Rule::in(['persen_tarif_harian', 'nominal_tetap'])],
            'denda_telat_persen' => ['required_if:denda_telat_mode,persen_tarif_harian', 'nullable', 'integer', 'min:0', 'max:500'],
            'denda_telat_nominal' => ['required_if:denda_telat_mode,nominal_tetap', 'nullable', 'integer', 'min:0'],
        ]);

        Pengaturan::simpanNilai('denda_telat_mode', $dataValid['denda_telat_mode']);
        if (isset($dataValid['denda_telat_persen'])) {
            Pengaturan::simpanNilai('denda_telat_persen', (string) $dataValid['denda_telat_persen']);
        }
        if (isset($dataValid['denda_telat_nominal'])) {
            Pengaturan::simpanNilai('denda_telat_nominal', (string) $dataValid['denda_telat_nominal']);
        }

        return redirect()->route('admin.denda.index')->with('sukses', 'Pengaturan tarif denda keterlambatan berhasil diperbarui.');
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

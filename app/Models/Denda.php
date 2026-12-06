<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Denda extends Model
{
    // Taksiran harga unit baru ditetapkan sebesar 10x tarif sewa harian
    public const KELIPATAN_HARGA_ALAT = 10;

    // Standar persentase tingkat kerusakan alat
    public const SKALA_KERUSAKAN = [
        0 => ['label' => '0% (Kondisi Baik)', 'rincian' => 'Tidak ada kerusakan pada alat'],
        10 => ['label' => '10% (Kerusakan Ringan)', 'rincian' => 'Kotor berat, noda membandel, pasak atau tali kurang'],
        25 => ['label' => '25% (Kerusakan Sedang)', 'rincian' => 'Sobek kecil, resleting macet, komponen kecil hilang'],
        50 => ['label' => '50% (Kerusakan Berat)', 'rincian' => 'Frame patah, flysheet robek besar, kompor bermasalah'],
        75 => ['label' => '75% (Kerusakan Parah)', 'rincian' => 'Fungsi utama alat rusak dan butuh penggantian mayor'],
        100 => ['label' => '100% (Rusak Total / Hilang)', 'rincian' => 'Alat tidak dapat dipakai lagi atau hilang'],
    ];

    // Nama tabel di database
    protected $table = 'denda';

    // Kolom yang dapat diisi
    protected $fillable = [
        'penyewaan_id',
        'jenis_denda',
        'keterangan',
        'nominal_denda',
        'status_bayar',
    ];

    // Relasi ke transaksi penyewaan terkait
    public function penyewaan(): BelongsTo
    {
        return $this->belongsTo(Penyewaan::class, 'penyewaan_id');
    }

    // Hitung total tarif sewa harian untuk seluruh unit dalam transaksi
    public static function hitungTarifHarian(Penyewaan $penyewaan): float
    {
        return (float) $penyewaan->detailPenyewaan->sum(
            fn (DetailPenyewaan $detail) => (float) $detail->harga_satuan * (int) $detail->jumlah
        );
    }

    // Hitung nilai taksiran harga unit baru dalam transaksi
    public static function hitungNilaiUnit(Penyewaan $penyewaan): float
    {
        return self::hitungTarifHarian($penyewaan) * self::KELIPATAN_HARGA_ALAT;
    }

    // Hitung nominal denda berdasarkan persentase kerusakan
    public static function hitungDendaKerusakan(Penyewaan $penyewaan, int $persen): float
    {
        $persenValid = max(0, min(100, $persen));

        return round(self::hitungNilaiUnit($penyewaan) * ($persenValid / 100));
    }

    /**
     * Ambil aturan tarif denda keterlambatan per hari dari tabel pengaturan.
     *
     * @return array{mode: string, persen: int, nominal: int}
     */
    public static function ambilAturanKeterlambatan(): array
    {
        $mode = Pengaturan::ambilNilai('denda_telat_mode', 'persen_tarif_harian');
        if (! in_array($mode, ['persen_tarif_harian', 'nominal_tetap'], true)) {
            $mode = 'persen_tarif_harian';
        }

        $persen = max(0, min(500, (int) Pengaturan::ambilNilai('denda_telat_persen', '100')));
        $nominal = max(0, (int) Pengaturan::ambilNilai('denda_telat_nominal', '0'));

        return [
            'mode' => $mode,
            'persen' => $persen,
            'nominal' => $nominal,
        ];
    }

    // Hitung tarif denda keterlambatan per hari untuk suatu transaksi
    public static function hitungTarifTelatPerHari(Penyewaan $penyewaan): float
    {
        $aturan = self::ambilAturanKeterlambatan();

        if ($aturan['mode'] === 'nominal_tetap') {
            return (float) $aturan['nominal'];
        }

        return round(self::hitungTarifHarian($penyewaan) * ($aturan['persen'] / 100));
    }

    // Hitung total denda keterlambatan berdasarkan jumlah hari terlambat
    public static function hitungDendaKeterlambatan(Penyewaan $penyewaan, int $hariTerlambat): float
    {
        if ($hariTerlambat <= 0) {
            return 0.0;
        }

        return (float) ($hariTerlambat * self::hitungTarifTelatPerHari($penyewaan));
    }
}

<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class AlatCamping extends Model
{
    // Nama tabel di database
    protected $table = 'alat_camping';

    // Kolom yang dapat diisi
    protected $fillable = [
        'kategori_id',
        'nama_alat',
        'deskripsi',
        'kelengkapan_standar',
        'harga_per_hari',
        'stok_total',
        'gambar',
    ];

    // Scope hemat bandwidth: hindari menarik payload Base64 gambar di query daftar
    public function scopeRingkasMedia(Builder $query): Builder
    {
        return $query
            ->select([
                'alat_camping.id',
                'alat_camping.kategori_id',
                'alat_camping.nama_alat',
                'alat_camping.deskripsi',
                'alat_camping.kelengkapan_standar',
                'alat_camping.harga_per_hari',
                'alat_camping.stok_total',
                'alat_camping.created_at',
                'alat_camping.updated_at',
            ])
            ->selectRaw("CASE WHEN alat_camping.gambar IS NULL OR alat_camping.gambar = '' THEN NULL WHEN alat_camping.gambar LIKE 'http%' THEN alat_camping.gambar ELSE '__media__' END AS gambar");
    }

    // Relasi ke kategori alat
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAlat::class, 'kategori_id');
    }

    // Relasi ke detail paket sewa
    public function detailPaketSewa(): HasMany
    {
        return $this->hasMany(DetailPaketSewa::class, 'alat_id');
    }

    // Relasi ke detail penyewaan
    public function detailPenyewaan(): HasMany
    {
        return $this->hasMany(DetailPenyewaan::class, 'alat_id');
    }

    // Hitung sisa stok tersedia pada rentang tanggal (opsional kecualikan 1 transaksi saat verifikasi ACC)
    public function hitungStokTersedia(string $tanggalSewa, string $tanggalKembali, ?int $kecualikanPenyewaanId = null): int
    {
        $terpakai = $this->detailPenyewaan()
            ->whereHas('penyewaan', function ($query) use ($tanggalSewa, $tanggalKembali, $kecualikanPenyewaanId) {
                $query->whereIn('status_sewa', ['menunggu_acc', 'siap_diambil', 'sedang_disewa'])
                    ->when($kecualikanPenyewaanId, fn ($q) => $q->where('id', '!=', $kecualikanPenyewaanId))
                    ->where('tanggal_sewa', '<=', $tanggalKembali)
                    ->where('tanggal_kembali', '>=', $tanggalSewa);
            })
            ->sum('jumlah');

        return max(0, $this->stok_total - (int) $terpakai);
    }

    /**
     * Hitung sisa stok tersedia untuk banyak alat sekaligus dalam 1 query GROUP BY (hilangkan N+1).
     *
     * @param  iterable<int, self>  $daftarAlat
     * @return Collection<int, int>
     */
    public static function hitungStokTersediaBatch(iterable $daftarAlat, string $tanggalSewa, string $tanggalKembali): Collection
    {
        $koleksi = collect($daftarAlat);
        if ($koleksi->isEmpty()) {
            return collect();
        }

        $alatIds = $koleksi->pluck('id')->all();

        $terpakaiPerAlat = DetailPenyewaan::query()
            ->selectRaw('detail_penyewaan.alat_id, SUM(detail_penyewaan.jumlah) as total_terpakai')
            ->join('penyewaan', 'penyewaan.id', '=', 'detail_penyewaan.penyewaan_id')
            ->whereIn('detail_penyewaan.alat_id', $alatIds)
            ->whereIn('penyewaan.status_sewa', ['menunggu_acc', 'siap_diambil', 'sedang_disewa'])
            ->where('penyewaan.tanggal_sewa', '<=', $tanggalKembali)
            ->where('penyewaan.tanggal_kembali', '>=', $tanggalSewa)
            ->groupBy('detail_penyewaan.alat_id')
            ->pluck('total_terpakai', 'alat_id');

        return $koleksi->mapWithKeys(fn (self $alat) => [
            $alat->id => max(0, (int) $alat->stok_total - (int) ($terpakaiPerAlat[$alat->id] ?? 0)),
        ]);
    }

    // URL gambar alat yang di-stream lewat route /media (Base64 tidak masuk HTML)
    public function getGambarUrlAttribute(): ?string
    {
        return MediaHelper::streamUrl($this, 'alat_camping', 'gambar');
    }
}


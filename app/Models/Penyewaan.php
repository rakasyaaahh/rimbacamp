<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penyewaan extends Model
{
    // Kolom non-media untuk query daftar agar kolom Base64 (bukti_bayar, foto_ktp_jaminan, settlement_proof) tidak ditarik
    public const KOLOM_TANPA_MEDIA = [
        'penyewaan.id',
        'penyewaan.kode_booking',
        'penyewaan.user_id',
        'penyewaan.petugas_id',
        'penyewaan.payment_method_id',
        'penyewaan.tanggal_sewa',
        'penyewaan.tanggal_kembali',
        'penyewaan.tanggal_dikembalikan_aktual',
        'penyewaan.hari_terlambat',
        'penyewaan.pickup_at',
        'penyewaan.tipe_pembayaran',
        'penyewaan.payment_type',
        'penyewaan.payment_status',
        'penyewaan.total_harga',
        'penyewaan.jumlah_dibayar',
        'penyewaan.dp_amount',
        'penyewaan.remaining_amount',
        'penyewaan.settlement_method',
        'penyewaan.settlement_note',
        'penyewaan.settled_at',
        'penyewaan.settled_by',
        'penyewaan.status_sewa',
        'penyewaan.is_offline',
        'penyewaan.created_by',
        'penyewaan.status_jaminan_ktp',
        'penyewaan.ktp_physical_match',
        'penyewaan.ktp_status',
        'penyewaan.catatan_penolakan',
        'penyewaan.catatan_kondisi',
        'penyewaan.created_at',
        'penyewaan.updated_at',
    ];
    // Label tampilan status sewa dan jaminan KTP
    public const LABEL_STATUS = [
        'menunggu_acc' => 'Menunggu ACC',
        'ditolak' => 'Ditolak',
        'siap_diambil' => 'Siap Diambil',
        'sedang_disewa' => 'Sedang Disewa',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'belum_diserahkan' => 'KTP Belum Diserahkan',
        'ditahan_di_toko' => 'KTP Ditahan di Toko',
        'dikembalikan' => 'KTP Dikembalikan',
    ];

    // Nama tabel di database
    protected $table = 'penyewaan';

    // Kolom yang dapat diisi
    protected $fillable = [
        'kode_booking',
        'user_id',
        'petugas_id',
        'payment_method_id',
        'tanggal_sewa',
        'tanggal_kembali',
        'tanggal_dikembalikan_aktual',
        'hari_terlambat',
        'pickup_at',
        'tipe_pembayaran',
        'payment_type',
        'payment_status',
        'total_harga',
        'jumlah_dibayar',
        'dp_amount',
        'remaining_amount',
        'bukti_bayar',
        'settlement_proof',
        'settlement_method',
        'settlement_note',
        'settled_at',
        'settled_by',
        'foto_ktp_jaminan',
        'status_sewa',
        'is_offline',
        'created_by',
        'status_jaminan_ktp',
        'ktp_physical_match',
        'ktp_status',
        'catatan_penolakan',
        'catatan_kondisi',
    ];

    // Konversi tipe data otomatis
    protected function casts(): array
    {
        return [
            'tanggal_sewa' => 'date',
            'tanggal_kembali' => 'date',
            'tanggal_dikembalikan_aktual' => 'date',
            'hari_terlambat' => 'integer',
            'pickup_at' => 'datetime',
            'settled_at' => 'datetime',
            'is_offline' => 'boolean',
            'ktp_physical_match' => 'boolean',
            'dp_amount' => 'integer',
            'remaining_amount' => 'integer',
        ];
    }

    // Scope query daftar tanpa menarik kolom Base64 besar dari Supabase (cukup flag boolean keberadaan berkas)
    public function scopeTanpaMedia(Builder $query): Builder
    {
        return $query
            ->select(self::KOLOM_TANPA_MEDIA)
            ->selectRaw("CASE WHEN penyewaan.bukti_bayar IS NOT NULL AND penyewaan.bukti_bayar <> '' THEN 1 ELSE 0 END AS has_bukti_bayar")
            ->selectRaw("CASE WHEN penyewaan.foto_ktp_jaminan IS NOT NULL AND penyewaan.foto_ktp_jaminan <> '' THEN 1 ELSE 0 END AS has_foto_ktp")
            ->selectRaw("CASE WHEN penyewaan.settlement_proof IS NOT NULL AND penyewaan.settlement_proof <> '' THEN 1 ELSE 0 END AS has_settlement_proof");
    }

    // Relasi ke akun pelanggan penyewa
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi ke akun petugas verifikator
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    // Relasi ke metode pembayaran yang dipilih
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    // Relasi ke petugas/admin yang memproses pelunasan DP
    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    // Relasi ke petugas/admin yang menginput pesanan offline
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relasi ke rincian item penyewaan
    public function detailPenyewaan(): HasMany
    {
        return $this->hasMany(DetailPenyewaan::class, 'penyewaan_id');
    }

    // Relasi ke daftar denda penyewaan
    public function denda(): HasMany
    {
        return $this->hasMany(Denda::class, 'penyewaan_id');
    }

    // Hitung sisa tagihan yang harus dilunasi (kompatibel dengan transaksi DP lama & baru)
    public function sisaTagihan(): int
    {
        if ($this->payment_status === 'paid' && (int) $this->remaining_amount === 0) {
            return 0;
        }

        if ((int) $this->remaining_amount > 0) {
            return (int) $this->remaining_amount;
        }

        return (int) max(0, round((float) $this->total_harga - (float) $this->jumlah_dibayar));
    }

    // Cek apakah transaksi menggunakan skema DP dan pembayaran sisanya belum dilunasi
    public function memilikiTagihanDpBelumLunas(): bool
    {
        $isDp = $this->tipe_pembayaran === 'dp' || $this->payment_type === 'dp';
        if (! $isDp) {
            return false;
        }

        return (int) $this->remaining_amount > 0
            || $this->payment_status !== 'paid'
            || ($this->settled_at === null && $this->sisaTagihan() > 0);
    }

    // Cek apakah transaksi berstatus DP aktif dan masih memiliki sisa tagihan
    public function adalahDpBelumLunas(): bool
    {
        if (in_array($this->status_sewa, ['ditolak', 'dibatalkan'], true)) {
            return false;
        }

        return $this->memilikiTagihanDpBelumLunas();
    }

    // Cek apakah transaksi DP sudah dilunasi penuh
    public function adalahDpSudahLunas(): bool
    {
        $isDp = $this->tipe_pembayaran === 'dp' || $this->payment_type === 'dp';

        return $isDp && ! $this->memilikiTagihanDpBelumLunas();
    }

    // Nominal DP awal untuk tampilan rincian
    public function nominalDpAwal(): int
    {
        if ((int) $this->dp_amount > 0) {
            return (int) $this->dp_amount;
        }

        return (int) round((float) $this->jumlah_dibayar);
    }

    // URL bukti bayar awal yang di-stream lewat route /media (Base64 tidak masuk HTML)
    public function getBuktiBayarUrlAttribute(): ?string
    {
        return MediaHelper::streamUrl($this, 'penyewaan', 'bukti_bayar');
    }

    // URL foto KTP jaminan yang di-stream lewat route /media (Base64 tidak masuk HTML)
    public function getFotoKtpUrlAttribute(): ?string
    {
        return MediaHelper::streamUrl($this, 'penyewaan', 'foto_ktp_jaminan');
    }

    // URL bukti pelunasan DP yang di-stream lewat route /media (Base64 tidak masuk HTML)
    public function getSettlementProofUrlAttribute(): ?string
    {
        return MediaHelper::streamUrl($this, 'penyewaan', 'settlement_proof');
    }
}

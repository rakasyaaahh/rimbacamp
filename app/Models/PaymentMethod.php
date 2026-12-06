<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    public const LABEL_TIPE = [
        'qris' => 'QRIS',
        'ewallet' => 'E-Wallet',
        'bank_transfer' => 'Transfer Bank',
        'cash' => 'Tunai di Toko',
    ];

    protected $table = 'payment_methods';

    protected $fillable = [
        'name',
        'type',
        'account_number',
        'account_name',
        'qris_image',
        'instructions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'payment_method_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Scope hemat bandwidth: hindari menarik Base64 qris_image di query daftar/checkout
    public function scopeRingkasMedia(Builder $query): Builder
    {
        return $query
            ->select([
                'payment_methods.id',
                'payment_methods.name',
                'payment_methods.type',
                'payment_methods.account_number',
                'payment_methods.account_name',
                'payment_methods.instructions',
                'payment_methods.is_active',
                'payment_methods.created_at',
                'payment_methods.updated_at',
            ])
            ->selectRaw("CASE WHEN payment_methods.qris_image IS NULL OR payment_methods.qris_image = '' THEN NULL WHEN payment_methods.qris_image LIKE 'http%' THEN payment_methods.qris_image ELSE '__media__' END AS qris_image");
    }

    public function labelTipe(): string
    {
        return self::LABEL_TIPE[$this->type] ?? $this->type;
    }

    // URL gambar QRIS yang di-stream lewat route /media (Base64 tidak masuk HTML)
    public function getQrisUrlAttribute(): ?string
    {
        return MediaHelper::streamUrl($this, 'payment_methods', 'qris_image');
    }
}

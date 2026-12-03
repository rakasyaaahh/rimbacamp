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

    public function labelTipe(): string
    {
        return self::LABEL_TIPE[$this->type] ?? $this->type;
    }

    // URL gambar QRIS yang kompatibel dengan Base64 Data URI dan fallback storage lokal
    public function getQrisUrlAttribute(): ?string
    {
        return MediaHelper::url($this->qris_image);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
    ];

    public static function ambilNilai(string $kunci, ?string $default = null): ?string
    {
        try {
            if (! Schema::hasTable('pengaturan')) {
                return $default;
            }

            $nilai = static::query()->where('kunci', $kunci)->value('nilai');

            return $nilai !== null ? (string) $nilai : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function simpanNilai(string $kunci, string $nilai): void
    {
        static::query()->updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai]
        );
    }
}

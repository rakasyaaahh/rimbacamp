<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MediaHelper
{
    // Batas ukuran biner (byte) sebelum gambar dikompres ulang di server
    public const BATAS_KOMPRESI = 600_000;

    // Batas ukuran biner (byte) hasil decode sebelum dikompres ulang saat di-stream
    public const BATAS_STREAM = 1_000_000;

    // Konversi file upload menjadi string Base64 Data URI untuk disimpan langsung ke database
    public static function toDataUri(UploadedFile $file): string
    {
        if (! $file->isValid() || ! $file->getRealPath()) {
            throw ValidationException::withMessages([
                'file' => 'Berkas gambar gagal diunggah atau rusak. Silakan pilih ulang berkas yang valid.',
            ]);
        }

        $konten = @file_get_contents($file->getRealPath());
        if ($konten === false || $konten === '') {
            throw ValidationException::withMessages([
                'file' => 'Berkas gambar kosong atau tidak dapat dibaca. Silakan unggah ulang.',
            ]);
        }

        $mime = $file->getMimeType() ?: $file->getClientMimeType() ?: 'image/jpeg';
        $kompres = static::kompresBiner($konten, static::BATAS_KOMPRESI);

        // Hasil kompresi GD selalu JPEG; bila tidak dikompresi pertahankan MIME aslinya
        $mimeHasil = $kompres === $konten ? $mime : 'image/jpeg';

        return 'data:'.$mimeHasil.';base64,'.base64_encode($kompres);
    }

    // Kompres cadangan di server memakai GD: skala sisi terpanjang lalu encode JPEG.
    // No-op bila GD tidak tersedia atau ukuran sudah di bawah batas.
    public static function kompresBiner(string $biner, int $batasByte, int $sisiMaks = 1280, int $kualitas = 75): string
    {
        if ($biner === '' || strlen($biner) <= $batasByte || ! extension_loaded('gd')) {
            return $biner;
        }

        $gambar = @imagecreatefromstring($biner);

        if ($gambar === false) {
            return $biner;
        }

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $sisiTerpanjang = max($lebar, $tinggi);

        if ($sisiTerpanjang > $sisiMaks) {
            $skala = $sisiMaks / $sisiTerpanjang;
            $gambar = imagescale($gambar, max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala)));

            if ($gambar === false) {
                return $biner;
            }
        }

        ob_start();
        imagejpeg($gambar, null, $kualitas);
        $hasil = (string) ob_get_clean();
        imagedestroy($gambar);

        // Jangan sampai hasil kompresi justru lebih besar dari aslinya
        return strlen($hasil) < strlen($biner) ? $hasil : $biner;
    }

    // Kembalikan URL streaming /media/... agar biner gambar tidak pernah masuk ke HTML
    public static function streamUrl(\Illuminate\Database\Eloquent\Model $model, string $tabel, string $kolom): ?string
    {
        $nilai = $model->{$kolom};

        if (blank($nilai)) {
            return null;
        }

        if (str_starts_with($nilai, 'http://') || str_starts_with($nilai, 'https://')) {
            return $nilai;
        }

        return route('media.stream', ['model' => $tabel, 'id' => $model->getKey(), 'field' => $kolom]);
    }

    // Hapus file lama hanya jika berupa path lokal dan bukan di environment production (read-only filesystem Vercel)
    public static function deleteIfLocal(?string $nilai): void
    {
        if (
            blank($nilai)
            || str_starts_with($nilai, 'data:')
            || str_starts_with($nilai, 'http://')
            || str_starts_with($nilai, 'https://')
            || app()->environment('production')
        ) {
            return;
        }

        try {
            Storage::disk('public')->delete($nilai);
        } catch (\Throwable) {
            // Abaikan error filesystem read-only
        }
    }
}

<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MediaHelper
{
    // Target ukuran biner maksimal (byte) di server agar penyimpanan Base64 ke PostgreSQL ringan (~80-180 KB)
    public const BATAS_KOMPRESI = 180_000;

    // Batas ukuran biner (byte) hasil decode sebelum dikompres ulang saat di-stream
    public const BATAS_STREAM = 1_000_000;

    // Lebar/tinggi maksimal gambar sebelum di-resize proporsional oleh PHP GD
    public const SISI_MAKS_DEFAULT = 1000;

    // Konversi file upload langsung dari memori menjadi string Base64 Data URI terkompresi (tanpa tulis disk lokal)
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
        $kompres = static::kompresBiner($konten, static::BATAS_KOMPRESI, static::SISI_MAKS_DEFAULT, 75);

        // Hasil kompresi GD selalu JPEG; bila tidak dikompresi pertahankan MIME aslinya
        $mimeHasil = $kompres === $konten ? $mime : 'image/jpeg';

        return 'data:'.$mimeHasil.';base64,'.base64_encode($kompres);
    }

    // Kompres & resize gambar di memori memakai PHP GD (width/height > 1000px atau ukuran > batasByte)
    public static function kompresBiner(
        string $biner,
        int $batasByte,
        int $sisiMaks = self::SISI_MAKS_DEFAULT,
        int $kualitas = 75
    ): string {
        if ($biner === '' || ! extension_loaded('gd')) {
            return $biner;
        }

        $gambar = @imagecreatefromstring($biner);
        if ($gambar === false) {
            return $biner;
        }

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $sisiTerpanjang = max($lebar, $tinggi);

        // Jika dimensi sudah <= sisiMaks dan ukuran sudah ringan, tidak perlu re-encode
        if ($sisiTerpanjang <= $sisiMaks && strlen($biner) <= $batasByte) {
            imagedestroy($gambar);

            return $biner;
        }

        $lebarBaru = $lebar;
        $tinggiBaru = $tinggi;
        if ($sisiTerpanjang > $sisiMaks) {
            $skala = $sisiMaks / $sisiTerpanjang;
            $lebarBaru = max(1, (int) round($lebar * $skala));
            $tinggiBaru = max(1, (int) round($tinggi * $skala));
        }

        // Render di kanvas putih bersih agar PNG transparan tidak berubah menjadi latar hitam saat encode JPEG
        $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);
        if ($kanvas === false) {
            imagedestroy($gambar);

            return $biner;
        }

        $putih = imagecolorallocate($kanvas, 255, 255, 255);
        imagefill($kanvas, 0, 0, $putih);
        imagecopyresampled($kanvas, $gambar, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);
        imagedestroy($gambar);

        $hasil = $biner;
        foreach ([$kualitas, 65, 55] as $q) {
            ob_start();
            imagejpeg($kanvas, null, $q);
            $kandidat = (string) ob_get_clean();
            if ($kandidat !== '' && strlen($kandidat) < strlen($hasil)) {
                $hasil = $kandidat;
            }
            if (strlen($hasil) <= $batasByte) {
                break;
            }
        }

        imagedestroy($kanvas);

        return $hasil;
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
            || isset($_ENV['VERCEL'])
            || isset($_SERVER['VERCEL'])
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

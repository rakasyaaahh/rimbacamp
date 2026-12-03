<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaHelper
{
    // Konversi file upload menjadi string Base64 Data URI untuk disimpan langsung ke database
    public static function toDataUri(UploadedFile $file): string
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType() ?: 'image/jpeg';
        $konten = file_get_contents($file->getRealPath());

        return 'data:'.$mime.';base64,'.base64_encode($konten === false ? '' : $konten);
    }

    // Kembalikan URL gambar yang siap dipakai di atribut src (mendukung Data URI, URL eksternal, dan fallback storage lama)
    public static function url(?string $nilai): ?string
    {
        if (blank($nilai)) {
            return null;
        }

        if (
            str_starts_with($nilai, 'data:')
            || str_starts_with($nilai, 'http://')
            || str_starts_with($nilai, 'https://')
        ) {
            return $nilai;
        }

        return asset('storage/'.ltrim($nilai, '/'));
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

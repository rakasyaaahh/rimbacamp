<?php

namespace App\Http\Controllers;

use App\Models\AlatCamping;
use App\Models\PaketSewa;
use App\Models\PaymentMethod;
use App\Models\Penyewaan;
use App\Support\MediaHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    /**
     * Peta whitelist tabel => [kolom => model, tingkat akses].
     * Hanya kolom gambar yang terdaftar di sini yang boleh di-stream,
     * supaya route ini tidak bisa dipakai membaca kolom sembarangan.
     */
    private const PETA = [
        'alat_camping' => ['model' => AlatCamping::class, 'kolom' => ['gambar' => 'publik']],
        'paket_sewa' => ['model' => PaketSewa::class, 'kolom' => ['gambar' => 'publik']],
        'payment_methods' => ['model' => PaymentMethod::class, 'kolom' => ['qris_image' => 'publik']],
        'penyewaan' => ['model' => Penyewaan::class, 'kolom' => [
            'bukti_bayar' => 'privat',
            'foto_ktp_jaminan' => 'privat',
            'settlement_proof' => 'privat',
        ]],
    ];

    // Stream biner gambar dari database agar Base64 tidak pernah masuk ke HTML
    public function stream(Request $request, string $model, string $id, string $field): Response
    {
        $peta = self::PETA[$model] ?? abort(404);
        $tingkatAkses = $peta['kolom'][$field] ?? abort(404);

        // Cegah error PostgreSQL 22P02 bila ID bukan bilangan bulat positif
        if (! ctype_digit($id)) {
            abort(404);
        }

        // Tarik hanya kolom yang diminta (jangan tarik kolom Base64 lain di baris yang sama)
        $kolomSelect = $model === 'penyewaan' ? ['id', 'user_id', $field] : ['id', $field];
        $baris = $peta['model']::query()->select($kolomSelect)->find((int) $id) ?? abort(404);

        if ($tingkatAkses === 'privat' && ! $this->bolehAkses($request, $baris)) {
            abort(403);
        }

        $tersimpan = (string) $baris->{$field};

        [$mime, $biner] = $this->bacaMedia($tersimpan);

        // Data lama bisa berukuran >1 MB; kompres ulang agar respons tidak
        // menembus batas payload function Vercel (4.5 MB).
        if (strlen($biner) > MediaHelper::BATAS_STREAM) {
            $biner = MediaHelper::kompresBiner($biner, MediaHelper::BATAS_STREAM);
            $mime = 'image/jpeg';
        }

        if ($biner === '') {
            abort(404);
        }

        $etag = '"'.md5($biner).'"';
        $cacheControl = $tingkatAkses === 'privat' ? 'private, max-age=3600' : 'public, max-age=86400';
        $headers = [
            'ETag' => $etag,
            'Cache-Control' => $cacheControl,
        ];

        if ($tingkatAkses === 'privat') {
            $headers['Vary'] = 'Cookie';
        }

        // Hormati HTTP conditional request (304 Not Modified) agar gambar tidak diunduh berulang kali
        $ifNoneMatch = trim((string) $request->header('If-None-Match', ''));
        if ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === 'W/'.$etag)) {
            return response('', 304, $headers);
        }

        return response($biner, 200, array_merge($headers, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($biner),
        ]));
    }

    // Dokumen KTP & bukti bayar hanya untuk petugas/admin atau pemilik transaksi
    private function bolehAkses(Request $request, Penyewaan $penyewaan): bool
    {
        $pengguna = $request->user();

        if (! $pengguna) {
            return false;
        }

        return in_array($pengguna->peran, ['admin', 'petugas'], true)
            || $penyewaan->user_id === $pengguna->id;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function bacaMedia(string $tersimpan): array
    {
        if (str_starts_with($tersimpan, 'data:')) {
            $mime = explode(',', $tersimpan, 2)[0];
            $mime = str_contains($mime, ';') ? explode(';', substr($mime, 5))[0] : 'image/jpeg';
            $base64 = substr($tersimpan, strpos($tersimpan, ',') + 1);

            return [$mime ?: 'image/jpeg', base64_decode($base64, true) ?: ''];
        }

        if (str_starts_with($tersimpan, 'http://') || str_starts_with($tersimpan, 'https://')) {
            return ['image/jpeg', ''];
        }

        // Fallback berkas lama di disk public (sebelum migrasi Base64)
        try {
            $biner = Storage::disk('public')->get($tersimpan) ?: '';
            $mime = Storage::disk('public')->mimeType($tersimpan) ?: 'image/jpeg';
        } catch (\Throwable) {
            // Filesystem read-only / berkas lama sudah tidak ada di Vercel
            return ['image/jpeg', ''];
        }

        return [$mime, $biner];
    }
}

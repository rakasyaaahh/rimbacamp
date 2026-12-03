<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LayananCekNik
{
    // Periksa NIK ke API parse1337 dengan cache hasil sukses
    public function periksaNik(string $nik): array
    {
        if (! preg_match('/^\d{16}$/', $nik)) {
            return $this->gagal('Format NIK harus berupa 16 digit angka.');
        }

        $dataTersimpan = null;
        try {
            $dataTersimpan = Cache::get("cek_nik.{$nik}");
        } catch (\Throwable) {
            // Abaikan error baca cache pada serverless
        }

        if ($dataTersimpan) {
            return $this->berhasil($dataTersimpan);
        }

        try {
            $respon = Http::acceptJson()
                ->timeout(10)
                ->withOptions(['verify' => $this->sertifikatCa()])
                ->get(config('services.cek_nik.url'), ['nik' => $nik]);
        } catch (\Throwable $e) {
            Log::warning('Gagal menghubungi API cek NIK', ['nik' => $nik, 'galat' => $e->getMessage()]);

            return $this->gagal('Layanan verifikasi NIK tidak dapat dihubungi. Coba beberapa saat lagi.');
        }

        if ($respon->failed() || $respon->json('status') !== 'success') {
            return $this->gagal($respon->json('pesan') ?: 'NIK tidak valid.');
        }

        $data = $respon->json('data');
        if (! is_array($data)) {
            return $this->gagal('Format respon layanan verifikasi NIK tidak sesuai.');
        }

        $dataTerstruktur = [
            'nik' => $this->potongString($data['nik'] ?? $nik, 16) ?: $nik,
            'jenis_kelamin' => $this->potongString($data['kelamin'] ?? null, 20),
            'tanggal_lahir' => $this->uraiTanggalLahir($data['lahir'] ?? null),
            'provinsi' => $this->potongString($data['provinsi'] ?? null, 100),
            'kota_kabupaten' => $this->potongString($data['kotakab'] ?? null, 100),
            'kecamatan' => $this->potongString($data['kecamatan'] ?? null, 100),
            'kode_pos' => $this->potongString($data['tambahan']['kodepos'] ?? null, 10),
        ];

        try {
            Cache::put("cek_nik.{$nik}", $dataTerstruktur, now()->addDay());
        } catch (\Throwable) {
            // Abaikan error tulis cache pada serverless
        }

        return $this->berhasil($dataTerstruktur);
    }

    // Urai format tanggal lahir dari API secara aman tanpa melempar exception
    private function uraiTanggalLahir(mixed $nilai): ?string
    {
        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        $nilai = trim($nilai);
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $nilai)->format('Y-m-d');
            } catch (\Throwable) {
                // Coba format berikutnya
            }
        }

        return null;
    }

    // Batasi panjang teks sesuai kolom PostgreSQL agar tidak memicu String data right truncated
    private function potongString(mixed $nilai, int $maks): ?string
    {
        if (! is_string($nilai) && ! is_numeric($nilai)) {
            return null;
        }

        $bersih = trim((string) $nilai);

        return $bersih === '' ? null : mb_substr($bersih, 0, $maks);
    }

    // Pakai CA bundle lokal jika tersedia agar SSL valid di Windows
    private function sertifikatCa(): string|bool
    {
        $lokasi = config('services.cek_nik.ca_bundle');

        return $lokasi && is_file($lokasi) ? $lokasi : true;
    }

    // Format respon sukses
    private function berhasil(array $data): array
    {
        return ['berhasil' => true, 'pesan' => 'NIK valid dan terverifikasi.', 'data' => $data];
    }

    // Format respon gagal
    private function gagal(string $pesan): array
    {
        return ['berhasil' => false, 'pesan' => $pesan];
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tambahIndeks = function (string $tabel, array|string $kolom, string $namaIndeks): void {
            if (! Schema::hasTable($tabel) || Schema::hasIndex($tabel, $namaIndeks)) {
                return;
            }

            Schema::table($tabel, function (Blueprint $table) use ($kolom, $namaIndeks) {
                $table->index($kolom, $namaIndeks);
            });
        };

        // Indeks utama tabel penyewaan (status, pemilik, tanggal, urutan)
        $tambahIndeks('penyewaan', 'status_sewa', 'idx_penyewaan_status_sewa');
        $tambahIndeks('penyewaan', 'user_id', 'idx_penyewaan_user_id');
        $tambahIndeks('penyewaan', 'created_at', 'idx_penyewaan_created_at');
        $tambahIndeks('penyewaan', ['status_sewa', 'tanggal_sewa', 'tanggal_kembali'], 'idx_penyewaan_status_jadwal');

        // Indeks relasi detail_penyewaan & katalog alat (krusial di PostgreSQL karena FK tidak otomatis terindeks)
        $tambahIndeks('detail_penyewaan', 'penyewaan_id', 'idx_detail_penyewaan_penyewaan_id');
        $tambahIndeks('detail_penyewaan', 'alat_id', 'idx_detail_penyewaan_alat_id');
        $tambahIndeks('alat_camping', 'kategori_id', 'idx_alat_camping_kategori_id');

        // Indeks tabel denda & pengguna
        $tambahIndeks('denda', 'penyewaan_id', 'idx_denda_penyewaan_id');
        $tambahIndeks('denda', 'jenis_denda', 'idx_denda_jenis_denda');
        $tambahIndeks('denda', 'status_bayar', 'idx_denda_status_bayar');
        $tambahIndeks('users', 'peran', 'idx_users_peran');
    }

    public function down(): void
    {
        $hapusIndeks = function (string $tabel, string $namaIndeks): void {
            if (! Schema::hasTable($tabel) || ! Schema::hasIndex($tabel, $namaIndeks)) {
                return;
            }

            Schema::table($tabel, function (Blueprint $table) use ($namaIndeks) {
                $table->dropIndex($namaIndeks);
            });
        };

        $hapusIndeks('penyewaan', 'idx_penyewaan_status_sewa');
        $hapusIndeks('penyewaan', 'idx_penyewaan_user_id');
        $hapusIndeks('penyewaan', 'idx_penyewaan_created_at');
        $hapusIndeks('penyewaan', 'idx_penyewaan_status_jadwal');
        $hapusIndeks('detail_penyewaan', 'idx_detail_penyewaan_penyewaan_id');
        $hapusIndeks('detail_penyewaan', 'idx_detail_penyewaan_alat_id');
        $hapusIndeks('alat_camping', 'idx_alat_camping_kategori_id');
        $hapusIndeks('denda', 'idx_denda_penyewaan_id');
        $hapusIndeks('denda', 'idx_denda_jenis_denda');
        $hapusIndeks('denda', 'idx_denda_status_bayar');
        $hapusIndeks('users', 'idx_users_peran');
    }
};

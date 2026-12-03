<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Ubah seluruh kolom penyimpanan gambar/file menjadi longText (TEXT di PostgreSQL) untuk menampung Base64 Data URI
    public function up(): void
    {
        if (Schema::hasTable('alat_camping') && Schema::hasColumn('alat_camping', 'gambar')) {
            Schema::table('alat_camping', function (Blueprint $table) {
                $table->longText('gambar')->nullable()->change();
            });
        }

        if (Schema::hasTable('paket_sewa') && Schema::hasColumn('paket_sewa', 'gambar')) {
            Schema::table('paket_sewa', function (Blueprint $table) {
                $table->longText('gambar')->nullable()->change();
            });
        }

        if (Schema::hasTable('payment_methods') && Schema::hasColumn('payment_methods', 'qris_image')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->longText('qris_image')->nullable()->change();
            });
        }

        if (Schema::hasTable('penyewaan')) {
            Schema::table('penyewaan', function (Blueprint $table) {
                if (Schema::hasColumn('penyewaan', 'bukti_bayar')) {
                    $table->longText('bukti_bayar')->nullable()->change();
                }
                if (Schema::hasColumn('penyewaan', 'foto_ktp_jaminan')) {
                    $table->longText('foto_ktp_jaminan')->nullable()->change();
                }
                if (Schema::hasColumn('penyewaan', 'settlement_proof')) {
                    $table->longText('settlement_proof')->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan ke varchar(255) agar data Base64 yang sudah tersimpan tidak terpotong
    }
};

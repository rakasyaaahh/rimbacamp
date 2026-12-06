<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('penyewaan', 'hari_terlambat')) {
            Schema::table('penyewaan', function (Blueprint $table) {
                $table->unsignedInteger('hari_terlambat')->default(0)->after('tanggal_dikembalikan_aktual');
            });
        }

        if (! Schema::hasTable('pengaturan')) {
            Schema::create('pengaturan', function (Blueprint $table) {
                $table->id();
                $table->string('kunci', 80)->unique();
                $table->string('nilai', 255)->nullable();
                $table->timestamps();
            });

            $sekarang = now();
            DB::table('pengaturan')->insert([
                [
                    'kunci' => 'denda_telat_mode',
                    'nilai' => 'persen_tarif_harian',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ],
                [
                    'kunci' => 'denda_telat_persen',
                    'nilai' => '100',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ],
                [
                    'kunci' => 'denda_telat_nominal',
                    'nilai' => '0',
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');

        if (Schema::hasColumn('penyewaan', 'hari_terlambat')) {
            Schema::table('penyewaan', function (Blueprint $table) {
                $table->dropColumn('hari_terlambat');
            });
        }
    }
};

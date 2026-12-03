<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            if (! Schema::hasColumn('penyewaan', 'payment_type')) {
                $table->string('payment_type', 20)->default('full')->after('tipe_pembayaran');
            }

            if (! Schema::hasColumn('penyewaan', 'payment_status')) {
                $table->string('payment_status', 20)->default('paid')->after('payment_type');
            }

            if (! Schema::hasColumn('penyewaan', 'dp_amount')) {
                $table->integer('dp_amount')->default(0)->after('jumlah_dibayar');
            }

            if (! Schema::hasColumn('penyewaan', 'remaining_amount')) {
                $table->integer('remaining_amount')->default(0)->after('dp_amount');
            }

            if (! Schema::hasColumn('penyewaan', 'settlement_proof')) {
                $table->longText('settlement_proof')->nullable()->after('bukti_bayar');
            }

            if (! Schema::hasColumn('penyewaan', 'settlement_method')) {
                $table->string('settlement_method', 100)->nullable()->after('settlement_proof');
            }

            if (! Schema::hasColumn('penyewaan', 'settlement_note')) {
                $table->text('settlement_note')->nullable()->after('settlement_method');
            }

            if (! Schema::hasColumn('penyewaan', 'settled_at')) {
                $table->dateTime('settled_at')->nullable()->after('settlement_note');
            }

            if (! Schema::hasColumn('penyewaan', 'settled_by')) {
                $table->foreignId('settled_by')
                    ->nullable()
                    ->after('settled_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('penyewaan', 'is_offline')) {
                $table->boolean('is_offline')->default(false)->after('status_sewa');
            }

            if (! Schema::hasColumn('penyewaan', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('is_offline')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('penyewaan', 'pickup_at')) {
                $table->dateTime('pickup_at')->nullable()->after('tanggal_dikembalikan_aktual');
            }

            if (! Schema::hasColumn('penyewaan', 'ktp_physical_match')) {
                $table->boolean('ktp_physical_match')->default(false)->after('status_jaminan_ktp');
            }

            if (! Schema::hasColumn('penyewaan', 'ktp_status')) {
                $table->string('ktp_status', 30)->nullable()->after('ktp_physical_match');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            foreach (['settled_by', 'created_by'] as $fkCol) {
                if (Schema::hasColumn('penyewaan', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }

            $kolomLain = [
                'payment_type',
                'payment_status',
                'dp_amount',
                'remaining_amount',
                'settlement_proof',
                'settlement_method',
                'settlement_note',
                'settled_at',
                'is_offline',
                'pickup_at',
                'ktp_physical_match',
                'ktp_status',
            ];

            $hapus = array_values(array_filter($kolomLain, fn ($col) => Schema::hasColumn('penyewaan', $col)));
            if ($hapus !== []) {
                $table->dropColumn($hapus);
            }
        });
    }
};

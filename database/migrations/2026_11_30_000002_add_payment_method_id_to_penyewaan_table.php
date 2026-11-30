<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            if (! Schema::hasColumn('penyewaan', 'payment_method_id')) {
                $table->foreignId('payment_method_id')
                    ->nullable()
                    ->after('petugas_id')
                    ->constrained('payment_methods')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('penyewaan', function (Blueprint $table) {
            if (Schema::hasColumn('penyewaan', 'payment_method_id')) {
                $table->dropConstrainedForeignId('payment_method_id');
            }
        });
    }
};

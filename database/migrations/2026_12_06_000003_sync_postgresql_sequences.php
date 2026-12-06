<?php

use App\Console\Commands\SyncPostgresSequencesCommand;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (SyncPostgresSequencesCommand::DAFTAR_TABEL as $tabel) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, 'id')) {
                continue;
            }

            DB::statement(
                "SELECT setval(pg_get_serial_sequence('{$tabel}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$tabel}\"), 1), (SELECT MAX(id) IS NOT NULL FROM \"{$tabel}\"))"
            );
        }
    }

    public function down(): void
    {
        // Sinkronisasi sequence bersifat aman dan tidak perlu rollback
    }
};

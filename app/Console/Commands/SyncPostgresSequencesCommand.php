<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncPostgresSequencesCommand extends Command
{
    protected $signature = 'db:sync-sequences';

    protected $description = 'Sinkronkan seluruh sequence primary key PostgreSQL (Supabase) dengan MAX(id) masing-masing tabel';

    /** @var list<string> */
    public const DAFTAR_TABEL = [
        'users',
        'kategori_alat',
        'alat_camping',
        'paket_sewa',
        'detail_paket_sewa',
        'payment_methods',
        'penyewaan',
        'detail_penyewaan',
        'denda',
        'pengaturan',
    ];

    public function handle(): int
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->warn('Koneksi database aktif bukan PostgreSQL (driver: '.DB::getDriverName().'). Tidak ada sequence yang perlu disinkronkan.');

            return self::SUCCESS;
        }

        foreach (self::DAFTAR_TABEL as $tabel) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, 'id')) {
                continue;
            }

            DB::statement(
                "SELECT setval(pg_get_serial_sequence('{$tabel}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$tabel}\"), 1), (SELECT MAX(id) IS NOT NULL FROM \"{$tabel}\"))"
            );

            $this->info("Sequence tabel [{$tabel}] berhasil disinkronkan.");
        }

        $this->info('Seluruh sequence PostgreSQL berhasil disinkronkan.');

        return self::SUCCESS;
    }
}

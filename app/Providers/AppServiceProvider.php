<?php

namespace App\Providers;

use App\Http\Controllers\VerifikasiPetugasController;
use App\Models\KategoriAlat;
use App\Models\Penyewaan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const CACHE_KATEGORI_NAVBAR = 'navbar_kategori_alat';

    public function register(): void
    {
        if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
            $storageBase = '/tmp/storage';
            foreach ([
                $storageBase.'/framework/cache/data',
                $storageBase.'/framework/sessions',
                $storageBase.'/framework/views',
                $storageBase.'/logs',
            ] as $dir) {
                if (! is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
            }

            if ($this->app->storagePath() !== $storageBase) {
                $this->app->useStoragePath($storageBase);
            }
        }
    }

    // Direktif Blade format rupiah, skema HTTPS proxy/produksi, dan View Composer hemat query
    public function boot(): void
    {
        if (app()->environment('production') || request()->header('X-Forwarded-Proto') === 'https' || request()->isSecure()) {
            URL::forceScheme('https');
        }

        Blade::directive('rupiah', fn (string $nilai) => "<?php echo 'Rp '.number_format((float) ($nilai), 0, ',', '.'); ?>");

        // Notifikasi pesanan masuk hanya dijalankan untuk Admin & Petugas
        View::composer('layouts.dashboard', function ($view): void {
            $pengguna = Auth::user();
            if ($pengguna && in_array($pengguna->peran, ['admin', 'petugas'], true)) {
                $view->with('notifikasiPesanan', VerifikasiPetugasController::ambilRingkasanNotifikasi());
            } else {
                $view->with('notifikasiPesanan', ['count' => 0, 'items' => []]);
            }
        });

        // Daftar kategori navbar publik di-cache sementara & hitung antrean aktif hanya untuk Admin/Petugas
        View::composer('layouts.publik', function ($view): void {
            $dataView = $view->getData();
            if (isset($dataView['daftarKategori'])) {
                $kategoriNavbar = $dataView['daftarKategori'];
            } else {
                try {
                    $kategoriNavbar = Cache::remember(
                        self::CACHE_KATEGORI_NAVBAR,
                        300,
                        fn () => KategoriAlat::orderBy('nama_kategori')->get(['id', 'nama_kategori', 'slug'])
                    );
                } catch (\Throwable) {
                    $kategoriNavbar = KategoriAlat::orderBy('nama_kategori')->get(['id', 'nama_kategori', 'slug']);
                }
            }

            $pengguna = Auth::user();
            $jumlahPesananAktifNavbar = 0;
            if ($pengguna && in_array($pengguna->peran, ['admin', 'petugas'], true)) {
                $jumlahPesananAktifNavbar = Penyewaan::whereIn('status_sewa', ['menunggu_acc', 'siap_diambil', 'sedang_disewa'])->count();
            }

            $view->with('kategoriNavbar', $kategoriNavbar);
            $view->with('jumlahPesananAktifNavbar', $jumlahPesananAktifNavbar);
        });
    }
}

<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    // Direktif Blade format rupiah dan skema HTTPS saat lewat proxy ngrok
    public function boot(): void
    {
        if (request()->header('X-Forwarded-Proto') === 'https' || request()->isSecure()) {
            URL::forceScheme('https');
        }

        Blade::directive('rupiah', fn (string $nilai) => "<?php echo 'Rp '.number_format((float) ($nilai), 0, ',', '.'); ?>");
    }
}

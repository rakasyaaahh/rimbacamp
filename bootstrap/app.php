<?php

use App\Http\Middleware\CekPeran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai reverse proxy Vercel / ngrok agar HTTPS, session cookie, dan CSRF token selalu valid
        $middleware->trustProxies(at: '*');

        // Daftarkan alias middleware peran
        $middleware->alias([
            'peran' => CekPeran::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Arahkan storage_path ke /tmp/storage saat berjalan di lingkungan read-only Vercel Serverless
if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
    $storageBase = '/tmp/storage';
    foreach ([
        $storageBase.'/app/public',
        $storageBase.'/framework/cache/data',
        $storageBase.'/framework/sessions',
        $storageBase.'/framework/views',
        $storageBase.'/logs',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

    $app->useStoragePath($storageBase);
}

return $app;

<?php

// Pastikan direktori writable di /tmp/storage tersedia sebelum Laravel boot pada Vercel Serverless
if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
    $storageBase = '/tmp/storage';
    foreach ([
        $storageBase.'/app/public',
        $storageBase.'/framework/cache/data',
        $storageBase.'/framework/sessions',
        $storageBase.'/framework/testing',
        $storageBase.'/framework/views',
        $storageBase.'/logs',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

    $_ENV['APP_STORAGE'] = $storageBase;
    $_SERVER['APP_STORAGE'] = $storageBase;
    $_ENV['VIEW_COMPILED_PATH'] = $storageBase.'/framework/views';
    $_SERVER['VIEW_COMPILED_PATH'] = $storageBase.'/framework/views';
}

require __DIR__.'/../public/index.php';

<?php

/*
 * Pintu masuk untuk Vercel. Di server biasa / XAMPP file ini tidak dipakai (lihat public/index.php).
 * Disk Vercel hanya bisa ditulis di /tmp dan isinya tidak permanen.
 */

$storage = '/tmp/storage';
foreach (['app/private', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
    if (! is_dir("$storage/$dir")) {
        @mkdir("$storage/$dir", 0755, true);
    }
}

$env = [
    'VERCEL' => '1',
    'LARAVEL_STORAGE_PATH' => $storage,
    'VIEW_COMPILED_PATH' => "$storage/framework/views",
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
];
foreach ($env as $key => $value) {
    $_ENV[$key] = $_SERVER[$key] = $value;
    putenv("$key=$value");
}

// Tanpa ini Laravel menganggap "/api" sebagai folder dasar dan route /api/cctv/events menjadi 404
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

require __DIR__.'/../public/index.php';

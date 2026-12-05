<?php

/**
 * Entrypoint serverless Vercel untuk Laravel 12.
 *
 * Di Vercel, disk proyek hanya-baca; yang bisa ditulis hanya /tmp (dan isinya hilang
 * saat instance didaur ulang). Karena itu:
 *  - cache config/route/view diarahkan ke /tmp lewat env di vercel.json;
 *  - mode DEMO (DB_CONNECTION=sqlite): database SQLite dibuat di /tmp lalu di-migrate + seed
 *    otomatis saat instance baru menyala. Data yang diinput pengunjung bisa hilang sewaktu-waktu.
 *  - mode PRODUKSI: isi DB_CONNECTION/DB_HOST/... (MySQL/PostgreSQL online) di Environment
 *    Variables Vercel; blok SQLite di bawah otomatis dilewati.
 */

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$viewPath = getenv('VIEW_COMPILED_PATH') ?: '/tmp/views';
if (! is_dir($viewPath)) {
    @mkdir($viewPath, 0755, true);
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

$connection = getenv('DB_CONNECTION') ?: 'sqlite';
$sqlitePath = getenv('DB_DATABASE') ?: '/tmp/database.sqlite';

if ($connection === 'sqlite' && ! file_exists($sqlitePath)) {
    // Kunci agar hanya satu proses yang menyiapkan database pada instance yang sama.
    $lock = fopen($sqlitePath.'.lock', 'c');
    flock($lock, LOCK_EX);

    if (! file_exists($sqlitePath)) {
        $building = $sqlitePath.'.building';
        @unlink($building);
        touch($building);

        $kernel = $app->make(ConsoleKernel::class);
        $kernel->bootstrap();
        config(['database.connections.sqlite.database' => $building]);
        $exitCode = $kernel->call('migrate', ['--force' => true, '--seed' => true]);
        app('db')->purge('sqlite'); // tutup koneksi ke file sementara sebelum di-rename

        if ($exitCode === 0) {
            rename($building, $sqlitePath); // baru dipakai setelah migrate + seed selesai
        } else {
            error_log('[vercel] migrate --seed gagal: '.$kernel->output());
        }

        config(['database.connections.sqlite.database' => $sqlitePath]);
    }

    flock($lock, LOCK_UN);
    fclose($lock);
}

$app->handleRequest(Request::capture());

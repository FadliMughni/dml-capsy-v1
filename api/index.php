<?php

/**
 * Entrypoint serverless Vercel untuk Laravel 12.
 *
 * Di Vercel, disk proyek hanya-baca; yang bisa ditulis hanya /tmp (isinya hilang saat
 * instance didaur ulang). Karena itu:
 *  - cache config/route/view diarahkan ke /tmp lewat env di vercel.json;
 *  - mode DEMO (DB_CONNECTION=sqlite): database jadi database/demo/demo.sqlite disalin ke /tmp
 *    saat instance baru menyala. Migration TIDAK dijalankan di Vercel karena SQLite di runtime
 *    vercel-php masih versi 3.7.17 (Laravel 12 butuh >= 3.35 untuk mengubah tabel).
 *    Data yang diinput pengunjung bisa hilang sewaktu-waktu.
 *  - mode MYSQL: isi DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
 *    dan MYSQL_ATTR_SSL_CA di Environment Variables Vercel; blok SQLite di bawah otomatis dilewati.
 *    Jangan tulis DB_* di vercel.json supaya tidak bertabrakan dengan nilai tersebut.
 *
 * Membuat ulang database demo (jalankan di komputer lokal setelah mengubah migration/seeder):
 *   Remove-Item database/demo/demo.sqlite; New-Item database/demo/demo.sqlite
 *   $env:DB_DATABASE = "$PWD/database/demo/demo.sqlite"; php artisan migrate --force --seed; Remove-Item Env:DB_DATABASE
 */

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$viewPath = getenv('VIEW_COMPILED_PATH') ?: '/tmp/views';
if (! is_dir($viewPath)) {
    @mkdir($viewPath, 0755, true);
}

$connection = getenv('DB_CONNECTION') ?: 'sqlite';
$sqlitePath = getenv('DB_DATABASE') ?: '/tmp/database.sqlite';
$demoDatabase = __DIR__.'/../database/demo/demo.sqlite';

if ($connection === 'sqlite') {
    foreach (['DB_CONNECTION' => $connection, 'DB_DATABASE' => $sqlitePath] as $key => $value) {
        putenv("$key=$value");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

if ($connection === 'sqlite' && ! file_exists($sqlitePath)) {
    if (is_file($demoDatabase)) {
        // Salin ke file sementara dulu lalu rename, agar request lain tidak membaca file setengah jadi.
        $tmp = $sqlitePath.'.'.getmypid().'.tmp';
        if (copy($demoDatabase, $tmp)) {
            rename($tmp, $sqlitePath);
        }
    } else {
        error_log('[vercel] database/demo/demo.sqlite tidak ditemukan; halaman yang memakai database akan gagal.');
    }
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());

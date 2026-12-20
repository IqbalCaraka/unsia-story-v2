<?php

/**
 * Entry point untuk cPanel.
 *
 * Berkas ini disalin oleh .cpanel.yml menjadi public_html/index.php.
 * Bedanya dengan public/index.php bawaan Laravel: kode aplikasi tidak berada
 * satu tingkat di atas web root, melainkan di folder terpisah di luar
 * public_html supaya tidak bisa dibuka lewat browser.
 *
 *   /home/user/
 *   |-- laravel/unsia-story-v2/   <- app, config, routes, storage, vendor, .env
 *   `-- public_html/              <- hanya isi folder public/
 *
 * Kalau APPPATH di .cpanel.yml diubah, sesuaikan juga baris $app_root di bawah.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$app_root = __DIR__ . '/../laravel/unsia-story-v2';

if (! is_file($app_root . '/vendor/autoload.php')) {
    http_response_code(500);
    exit('Aplikasi belum siap: vendor/autoload.php tidak ditemukan. Jalankan "composer install" di ' . $app_root);
}

// Mode maintenance Laravel (php artisan down)...
if (file_exists($maintenance = $app_root . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Composer autoloader...
require $app_root . '/vendor/autoload.php';

// Bootstrap Laravel lalu tangani request...
/** @var Application $app */
$app = require_once $app_root . '/bootstrap/app.php';

/*
 * AKAR PUBLIK DIARAHKAN KE FOLDER INI, yaitu public_html.
 *
 * Tanpa baris ini public_path() memulangkan $app_root . '/public' — folder
 * sumber yang isinya DISALIN ke public_html oleh .cpanel.yml, dan sama sekali
 * tidak dilayani web server. Akibatnya setiap unggahan saat aplikasi berjalan
 * tersimpan di tempat yang tidak bisa dibuka siapa pun: foto profil, gambar
 * blog, dan kalender akademik semuanya mendarat di sana.
 *
 * Yang membuatnya sulit disadari: unggahannya BERHASIL. Berkasnya benar-benar
 * tersimpan, jalurnya tercatat rapi di basis data, dan tidak ada galat apa pun
 * — hanya URL-nya yang selamanya memulangkan 404.
 *
 * __DIR__, bukan jalur yang ditulis tangan: berkas ini memang disalin menjadi
 * public_html/index.php, jadi letaknya sendiri sudah merupakan jawabannya.
 * Kalau suatu saat tata letaknya berubah, ia ikut benar dengan sendirinya.
 *
 * Hanya berlaku di server. Pengembangan lokal memakai public/index.php bawaan
 * Laravel, yang public_path()-nya memang sudah benar.
 */
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());

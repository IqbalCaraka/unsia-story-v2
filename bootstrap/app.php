<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminAuth::class,
            'superadmin' => \App\Http\Middleware\SuperadminAuth::class,
            'downline' => \App\Http\Middleware\DownlineAuth::class,
        ]);

        /*
         | Webhook Telegram dibebaskan dari pemeriksaan CSRF.
         |
         | Telegram tidak bisa mengirim token CSRF — ia bukan peramban dan tidak
         | memegang session. Yang menjaga alamat itu adalah header
         | X-Telegram-Bot-Api-Secret-Token, diperiksa paling awal di
         | controllernya, ditambah keharusan chat pengirimnya terdaftar.
         |
         | DIKERJAKAN DI SINI, BUKAN DENGAN withoutMiddleware() DI RUTENYA.
         |
         | Pengecualian per-rute dengan nama kelas TIDAK BERLAKU di aplikasi ini:
         | grup `web` memuat PreventRequestForgery, sedangkan yang biasa
         | disebutkan orang adalah ValidateCsrfToken — turunannya. Nama yang
         | tidak cocok membuat pengecualiannya diam-diam tidak berbuat apa-apa,
         | dan Telegram menerima 419 pada setiap tombol yang ditekan tanpa ada
         | yang terlihat salah di kodenya.
         |
         | Jalur ini memakai pencocokan ALAMAT, bukan nama kelas, jadi ia tidak
         | ikut patah kalau nama kelasnya berganti lagi di versi Laravel
         | berikutnya.
         */
        $middleware->validateCsrfTokens(except: [
            'telegram/webhook',
        ]);

        /*
         | Pencatat asal kunjungan.
         |
         | DIPASANG PADA SELURUH GRUP `web`, bukan di rute tertentu. Iklan boleh
         | mengarah ke halaman mana pun, dan daftar "halaman yang boleh menerima
         | iklan" adalah daftar yang pasti ketinggalan pada kampanye berikutnya —
         | diam-diam, sebab yang hilang cuma label asalnya, bukan prospeknya.
         |
         | Ditaruh di ujung (append) supaya ia berjalan sesudah StartSession;
         | tanpa sesi yang sudah hidup, tidak ada tempat untuk menitipkan
         | hasilnya.
         */
        $middleware->web(append: [
            \App\Http\Middleware\CatatAsalKunjungan::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

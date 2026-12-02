<?php

namespace App\Providers;

use App\Models\PengajuanCashback;
use App\Models\PengajuanUbahNim;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paginasi memakai tampilan Bootstrap, bukan bawaan Laravel.
        //
        // Bawaannya ditulis untuk Tailwind. Situs ini memakai Bootstrap, jadi
        // kelas-kelas Tailwind di sana tidak berarti apa-apa — dan ikon panah
        // "Previous"/"Next" yang berupa SVG tanpa atribut ukuran lalu melar
        // memenuhi layar, sebab yang seharusnya mengecilkannya adalah kelas
        // Tailwind yang tidak pernah dimuat.
        //
        // Disetel di sini, bukan di tiap Blade: kesembilan halaman berpaginasi
        // memanggil links() tanpa argumen, dan menuliskan nama tampilannya satu
        // per satu berarti halaman berpaginasi berikutnya akan rusak lagi tanpa
        // ada yang menyadarinya.
        Paginator::useBootstrapFive();

        // Badge jumlah pengajuan yang menunggu tindakan admin, di sidebar.
        // Mahasiswa memakai layout yang sama tapi tidak melihat badge ini,
        // jadi query-nya dilewati supaya tidak membebani tiap halaman mereka.
        View::composer('layouts.admin', function ($view) {
            if (! auth()->check() || ! auth()->user()->isPengelola()) {
                return;
            }

            $view->with([
                'jumlahPengajuanNim' => PengajuanUbahNim::menunggu()->count(),
                // Termasuk yang sudah diverifikasi tapi belum ditransfer.
                'jumlahCashback' => PengajuanCashback::whereIn('status', ['menunggu', 'diverifikasi'])->count(),
            ]);
        });
    }
}

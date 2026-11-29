<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan lewat e-wallet tidak punya nomor tujuan.
 *
 * Jalur e-wallet hanya untuk mahasiswa yang tidak punya rekening atas nama
 * sendiri, dan pencairannya diurus admin manual lewat WhatsApp — nomornya
 * ditanyakan di sana. Memaksa kolom ini terisi hanya akan membuat jalur itu
 * menyimpan nilai palsu seperti "0" atau "-", yang nanti terbaca admin
 * seolah-olah nomor sungguhan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->string('nomor', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Baris tanpa nomor harus diisi dulu, kalau tidak MySQL menolak
        // mengembalikan kolomnya menjadi NOT NULL.
        DB::table('pengajuan_cashback')->whereNull('nomor')->update(['nomor' => '-']);

        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->string('nomor', 50)->nullable(false)->change();
        });
    }
};

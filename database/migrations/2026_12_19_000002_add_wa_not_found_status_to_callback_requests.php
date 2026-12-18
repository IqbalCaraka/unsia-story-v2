<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status ketiga pada permintaan callback: nomor WhatsApp-nya tidak ditemukan.
 *
 * Sebelumnya hanya ada 'pending' dan 'contacted', dan itu memaksa admin memilih
 * di antara dua kebohongan untuk nomor yang ternyata tidak terdaftar di
 * WhatsApp: menandainya 'contacted' padahal tidak pernah tersambung, atau
 * membiarkannya 'pending' selamanya sehingga daftar kerja tidak pernah habis
 * dan orang yang sama dicoba berulang kali.
 *
 * Keduanya merusak angka yang justru paling dipakai: persentase terhubungi. Yang
 * pertama menaikkannya tanpa dasar, yang kedua menahannya di bawah tanpa sebab
 * yang bisa diperbaiki.
 *
 * Nilainya 'wa_not_found', sebahasa dengan dua nilai yang sudah ada. Satu enum
 * berisi campuran dua bahasa memaksa siapa pun yang menulis kueri mengingat
 * mana yang pakai istilah apa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'contacted', 'wa_not_found'])
                ->default('pending')
                ->change();
        });
    }

    /**
     * Baris berstatus 'wa_not_found' dikembalikan ke 'pending' lebih dulu.
     *
     * Tanpa itu MySQL menolak penyempitan enum-nya, atau — lebih buruk —
     * mengubah nilai yang tidak lagi sah menjadi string kosong tanpa
     * memberitahu, sehingga barisnya hilang dari semua tab sekaligus.
     *
     * Dikembalikan ke 'pending', bukan 'contacted': mereka memang belum pernah
     * tersambung, dan menandainya terhubungi akan menyembunyikan orang yang
     * sebenarnya tidak pernah dihubungi.
     */
    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('callback_requests')
            ->where('status', 'wa_not_found')
            ->update(['status' => 'pending']);

        Schema::table('callback_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'contacted'])
                ->default('pending')
                ->change();
        });
    }
};

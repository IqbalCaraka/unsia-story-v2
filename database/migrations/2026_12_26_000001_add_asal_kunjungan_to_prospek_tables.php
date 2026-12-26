<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dari iklan mana prospek ini datang.
 *
 * NAMANYA `asal_kunjungan`, BUKAN `sumber`. Tabel rpl_leads sudah punya kolom
 * `sumber`, dan artinya sama sekali berbeda: formulir mana yang menghasilkan
 * baris itu ("RPL Konversi", "Tes Minat Bakat"). Memakai nama yang sama untuk
 * dua hal berbeda di satu tabel yang sama akan menyesatkan siapa pun yang
 * membacanya setahun lagi — termasuk yang menulisnya.
 *
 * NULLABLE, dan memang akan kosong untuk banyak baris. Prospek yang masuk
 * lewat /api/callback tidak punya sesi peramban, dan seluruh baris yang sudah
 * ada sebelum migrasi ini jelas tidak pernah dicatat asalnya. Nilai bawaan
 * seperti "langsung" akan berbohong tentang keduanya.
 *
 * TIDAK DIINDEKS. Kolomnya dipakai untuk dibaca di panel dan dihitung sesekali
 * per kampanye, bukan untuk mencari satu baris. Jumlah barisnya masih ribuan,
 * dan indeks di sini hanya menambah beban tulis pada jalur yang dilewati
 * setiap pengunjung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            $table->string('asal_kunjungan', 100)->nullable()->after('status');
        });

        Schema::table('rpl_leads', function (Blueprint $table) {
            $table->string('asal_kunjungan', 100)->nullable()->after('sumber');
        });
    }

    public function down(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            $table->dropColumn('asal_kunjungan');
        });

        Schema::table('rpl_leads', function (Blueprint $table) {
            $table->dropColumn('asal_kunjungan');
        });
    }
};

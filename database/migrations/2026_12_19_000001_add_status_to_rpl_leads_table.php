<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda sudah atau belum dichat pada prospek Konversi Mata Kuliah.
 *
 * Panel /admin/konversi semula hanya bisa dibaca. Tanpa penanda ini tidak ada
 * cara membedakan prospek yang sudah ditindaklanjuti dari yang belum, sehingga
 * daftarnya bercampur dan orang yang sama dihubungi berulang kali — persis
 * keadaan yang pernah terjadi di panel Callback sebelum tab statusnya ada.
 *
 * Nilai dan namanya sengaja sama persis dengan callback_requests.status:
 * 'pending' dan 'contacted'. Dua tabel yang menjawab pertanyaan yang sama tidak
 * boleh memakai dua kosakata berbeda — kalau tidak, setiap kueri yang
 * menggabungkan keduanya harus mengingat mana yang pakai istilah apa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rpl_leads', function (Blueprint $table) {
            // Default 'pending': seluruh baris yang sudah ada memang belum
            // pernah ditandai, dan menganggapnya sudah dihubungi akan
            // menyembunyikan ratusan prospek dari daftar kerja sejak hari
            // pertama fitur ini hidup.
            $table->enum('status', ['pending', 'contacted'])
                ->default('pending')
                ->after('jenis_rpl');

            // Daftar kerjanya hampir selalu dibuka pada satu status saja, dan
            // itulah kueri yang paling sering dijalankan halaman ini.
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('rpl_leads', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};

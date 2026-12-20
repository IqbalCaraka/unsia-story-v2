<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kalender akademik, menempel pada tahun ajarnya sendiri.
 *
 * SENGAJA TIDAK DIBUATKAN TABEL TERSENDIRI. Tabel `tahun_ajar` sudah persis
 * entitas yang dibutuhkan kalender ini — berisi tahun dan semester, unik per
 * kombinasi keduanya. Tabel "kalender" terpisah berarti menyalin ulang tahun dan
 * semester di sana, lalu keduanya harus dijaga tetap sama selamanya; dan begitu
 * menyimpang, tidak ada yang memberitahu.
 *
 * Dua kolom, bukan satu:
 *
 *   kalender        — letak berkas PDF-nya
 *   kalender_aktif  — boleh ditampilkan ke publik atau belum
 *
 * Dipisah karena kedua keadaan itu memang berbeda. Berkas yang sudah diunggah
 * tetapi belum boleh diumumkan adalah keadaan yang nyata: kalender semester
 * depan sering sudah di tangan sebelum pengumumannya resmi. Kalau keaktifannya
 * ditebak dari ada-tidaknya berkas, satu-satunya cara menahan pengumuman adalah
 * menunda unggahannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahun_ajar', function (Blueprint $table) {
            // 500 aksara mengikuti kolom thumbnail blog: nama berkas unggahan
            // bisa panjang, dan memotongnya berarti berkasnya tidak ketemu lagi.
            $table->string('kalender', 500)->nullable()->after('nominal_cashback');

            // Default false. Berkas yang baru diunggah TIDAK langsung tayang —
            // menayangkannya sendiri berarti kalender yang belum disetujui bisa
            // terbit hanya karena seseorang mengunggahnya lebih dulu.
            $table->boolean('kalender_aktif')->default(false)->after('kalender');
        });
    }

    public function down(): void
    {
        Schema::table('tahun_ajar', function (Blueprint $table) {
            $table->dropColumn(['kalender', 'kalender_aktif']);
        });
    }
};

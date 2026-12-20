<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kalender akademik pindah ke tabelnya sendiri.
 *
 * KENAPA TIDAK JADI MENEMPEL DI tahun_ajar
 *
 * Tabel `tahun_ajar` unik per kombinasi tahun DAN semester: "2026/2027 Ganjil"
 * dan "2026/2027 Genap" adalah dua baris berbeda. Sementara satu kalender
 * akademik memuat kedua semester itu sekaligus dalam satu PDF.
 *
 * Akibatnya, menempelkan kalender di sana memaksa berkas yang sama diunggah
 * dua kali — lalu keduanya harus dijaga tetap sama, dan periode yang baru
 * diisi sebelah terlihat seolah belum punya kalender sama sekali.
 *
 * Kuncinya karena itu `tahun_ajar` saja ("2026/2027"), tanpa semester, dan
 * unik: satu tahun akademik hanya punya satu kalender.
 *
 * Kolom `kalender` dan `kalender_aktif` yang sempat ditambahkan ke tabel
 * tahun_ajar ikut dibuang di sini. Membiarkannya menganggur berarti ada dua
 * tempat yang tampak menyimpan hal yang sama, dan cepat atau lambat ada yang
 * mengisi yang salah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kalender_akademik', function (Blueprint $table) {
            $table->id();

            // "2026/2027". Tanpa semester, sebab satu berkas memuat keduanya.
            // Unik: satu tahun akademik satu kalender, dan percobaan menambah
            // yang kedua ditolak basis data, bukan cuma oleh validasi.
            $table->string('tahun_ajar', 20)->unique();

            // 500 aksara mengikuti kolom thumbnail blog: nama berkas unggahan
            // bisa panjang, dan memotongnya berarti berkasnya tidak ketemu lagi.
            $table->string('berkas', 500)->nullable();

            // Default false. Berkas yang baru diunggah TIDAK langsung tayang —
            // kalender semester depan sering sudah di tangan sebelum
            // pengumumannya resmi.
            $table->boolean('aktif')->default(false);

            $table->timestamps();

            $table->index('aktif');
        });

        // Dua kolom yang sempat dicoba di tahun_ajar. Diperiksa dulu karena
        // migrasi ini bisa dijalankan di basis data yang belum pernah
        // menerimanya — misalnya pemasangan baru dari nol.
        Schema::table('tahun_ajar', function (Blueprint $table) {
            if (Schema::hasColumn('tahun_ajar', 'kalender_aktif')) {
                $table->dropColumn('kalender_aktif');
            }

            if (Schema::hasColumn('tahun_ajar', 'kalender')) {
                $table->dropColumn('kalender');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tahun_ajar', function (Blueprint $table) {
            $table->string('kalender', 500)->nullable()->after('nominal_cashback');
            $table->boolean('kalender_aktif')->default(false)->after('kalender');
        });

        Schema::dropIfExists('kalender_akademik');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jalur masuk mahasiswa: Reguler, Alih Jenjang dan Transfer, atau Beasiswa.
 *
 * Disimpan sebagai varchar, bukan enum, meski pilihannya tertutup. Daftar
 * jalur ditetapkan kampus dan bisa bertambah; dengan enum, menambah satu
 * pilihan menuntut ALTER TABLE di produksi — dan di cPanel tanpa Terminal,
 * itu berarti menempel SQL lagi hanya untuk menambah satu kata. Daftarnya
 * tetap ditegakkan lewat config/pendaftaran.php dan validasi.
 *
 * Boleh kosong, sebab data mahasiswa lama diimpor sebelum kolom ini ada dan
 * jalur masuknya memang tidak pernah dicatat. Memaksanya terisi akan menuntut
 * seseorang menebak-nebak ratusan baris.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'jalur_masuk')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('jalur_masuk', 50)->nullable()->after('gelombang');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('jalur_masuk');
        });
    }
};

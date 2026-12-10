<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calon mahasiswa yang didata seorang downline.
 *
 * Ini BUKAN akun. Baris di sini hanya catatan prospek: nama dan nomor yang
 * sedang didampingi downline. Kalau orangnya kelak benar-benar mendaftar, ia
 * akan punya baris sendiri di `users` — keduanya sengaja tidak disatukan,
 * supaya prospek yang tidak jadi tidak meninggalkan akun kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calon_mahasiswa', function (Blueprint $table) {
            $table->id();

            $table->foreignId('downline_id')->constrained('downlines')->cascadeOnDelete();

            // Salinan kode downline pada saat calon ini didata. Kode di tabel
            // `downlines` boleh berubah kelak; yang disimpan di sini adalah
            // kode yang benar-benar dibagikan ke orang ini, sehingga ketika ia
            // mendaftar memakai kode tersebut, pasangannya tetap bisa dicari.
            $table->string('kode_downline', 50)->index();

            $table->string('nama', 150);
            $table->string('no_hp', 25);
            $table->string('email', 150)->nullable();

            // Prodi tujuan masih berupa minat, belum keputusan. Boleh kosong,
            // dan kalau prodinya dihapus kolomnya ikut dikosongkan.
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();

            // baru      : baru didata, belum disentuh
            // dihubungi : sudah dikontak, masih dipertimbangkan
            // mendaftar : sudah benar-benar mendaftar ke UNSIA
            // batal     : tidak jadi
            //
            // Potensi pendapatan dihitung dari seluruh baris; pendapatan yang
            // sudah terkonfirmasi hanya dari yang berstatus 'mendaftar'. Tanpa
            // pemisahan ini, angka potensi bisa dinaikkan hanya dengan
            // menambah nama, dan tidak ada cara membedakannya.
            $table->string('status', 20)->default('baru')->index();

            $table->text('catatan')->nullable();

            $table->timestamps();

            // Satu downline tidak perlu mendata nomor yang sama dua kali.
            // Antar-downline tidak dibatasi: dua mitra bisa saja mendampingi
            // orang yang sama, dan itu urusan yang diselesaikan manusia,
            // bukan ditolak diam-diam oleh basis data.
            $table->unique(['downline_id', 'no_hp']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calon_mahasiswa');
    }
};

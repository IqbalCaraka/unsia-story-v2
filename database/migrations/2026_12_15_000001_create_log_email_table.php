<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat setiap permintaan email, bukan hanya yang berhasil terkirim.
 *
 * Sebelum tabel ini ada, satu-satunya jejak pengiriman email adalah
 * Log::error ke storage/logs/laravel.log, dan itu pun hanya saat gagal.
 * Pengiriman yang berhasil tidak tercatat di mana pun, begitu juga permintaan
 * untuk alamat yang tidak terdaftar. Akibatnya pertanyaan yang paling sering
 * muncul — "mahasiswa ini bilang tidak menerima emailnya, sebenarnya
 * permintaannya masuk tidak?" — tidak bisa dijawab sama sekali.
 *
 * Yang dicatat adalah PERMINTAANNYA, bukan hanya pengirimannya. Permintaan
 * yang sengaja tidak dilayani pun masuk ke sini dengan status "dilewati" dan
 * alasannya, sebab justru itu yang perlu dilihat saat ada yang mengeluh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_email', function (Blueprint $table) {
            $table->id();

            // Alamat yang diminta, apa adanya seperti yang dicari sistem.
            // Disimpan walau alamatnya tidak terdaftar: tanpa itu, permintaan
            // dari orang yang salah ketik alamatnya tidak meninggalkan jejak
            // apa pun, padahal itulah penjelasan yang dicari.
            $table->string('tujuan');

            // Null kalau alamatnya tidak terdaftar, dan menjadi null lagi
            // kalau akunnya kelak dihapus — barisnya sendiri harus tetap ada.
            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete();

            // Varchar, bukan ENUM. Daftar yang sah ada di LogEmail::JENIS dan
            // LogEmail::STATUS, jadi menambah jenis email baru tidak perlu
            // migrasi dan tidak ada risiko daftar di skema berbeda dari
            // daftar di kode.
            $table->string('jenis', 40);
            $table->string('status', 20);

            // Pesan galat dari server email saat gagal, atau alasan saat
            // dilewati. Kosong saat berhasil.
            $table->text('keterangan')->nullable();

            // IPv6 bisa sampai 45 karakter.
            $table->string('ip', 45)->nullable();

            // Hanya created_at: baris log tidak pernah diubah setelah ditulis.
            $table->timestamp('created_at')->nullable();

            // Penyaringan di panel admin selalu berupa status diurutkan
            // terbaru, dan penelusuran keluhan selalu bermula dari alamatnya.
            $table->index(['status', 'created_at']);
            $table->index('tujuan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_email');
    }
};

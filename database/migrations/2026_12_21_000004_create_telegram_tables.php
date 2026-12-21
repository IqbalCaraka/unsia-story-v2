<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dua tabel untuk notifikasi callback lewat Telegram:
 * grup penerimanya, dan catatan salinan pesan yang sudah terkirim.
 *
 * KENAPA GRUP, BUKAN DAFTAR NOMOR PER ORANG
 * Timnya bekerja dari satu grup, dan notifikasi yang masuk ke grup terlihat
 * semua orang sekaligus — termasuk siapa yang sudah menekan "Sudah dihubungi".
 * Konsekuensinya disadari: hak aksesnya jadi setara keanggotaan grup, bukan
 * per orang. Siapa pun di dalam grup bisa membaca nama dan nomor seluruh
 * prospek lewat /belum.
 *
 * Konfirmasi lewat nomor HP tidak mungkin di grup: tombol "Bagikan nomor"
 * hanya berlaku di chat pribadi. Karena itu persetujuannya pindah ke panel,
 * tempat yang memang hanya bisa dibuka Super Admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_grup', function (Blueprint $table) {
            $table->id();

            /*
             | Chat id grup — selalu negatif dan panjang (-100 diikuti belasan
             | digit). Disimpan sebagai teks, bukan bilangan: sebagai teks ia
             | tidak mungkin terpotong diam-diam di mesin atau driver mana pun,
             | dan perbandingannya tetap persis sebab nilainya tidak pernah
             | dihitung.
             */
            $table->string('chat_id', 32)->unique();

            // Judul grup dari Telegram, supaya Super Admin tahu grup mana yang
            // sedang dimintai persetujuan. Boleh kosong kalau Telegram tidak
            // mengirimkannya.
            $table->string('judul', 150)->nullable();

            /*
             | MENUNGGU PERSETUJUAN SAMPAI SUPER ADMIN MENYETUJUINYA.
             |
             | Default false, bukan true. Siapa pun bisa menambahkan bot ini ke
             | grupnya sendiri — botnya publik, dan username-nya mudah ditebak.
             | Kalau grup yang baru menambahkan langsung aktif, satu orang asing
             | cukup menambahkan botnya lalu mengetik /belum untuk membaca nama
             | dan nomor telepon seluruh prospek.
             */
            $table->boolean('aktif')->default(false);

            // Kapan terakhir bot berhasil mengirim ke grup ini. Grup yang sudah
            // tidak bisa dikirimi — botnya dikeluarkan, grupnya dibubarkan —
            // hanya terlihat dari sini; Telegram tidak memberi tahu dengan cara
            // lain selain menolak pengiriman berikutnya.
            $table->timestamp('terakhir_kirim_pada')->nullable();
            $table->text('galat_terakhir')->nullable();

            $table->timestamps();
        });

        /*
        | Catatan salinan pesan yang sudah terkirim.
        |
        | Sekarang penerimanya satu grup, jadi salinannya pun satu. Tabel ini
        | tetap ada karena gunanya bukan hanya menyalin ke banyak tempat:
        | message_id-lah yang memungkinkan pesan lama DISUNTING saat tombolnya
        | ditekan. Tanpa itu, kartu permintaan yang sudah ditandai tetap
        | memperlihatkan tombol "Sudah dihubungi" yang seakan masih perlu
        | ditekan, dan orang kedua di grup menghubungi orang yang sama.
        */
        Schema::create('telegram_pesan_callback', function (Blueprint $table) {
            $table->id();

            // Dihapus berbarengan dengan permintaannya. Pesan yang menunjuk
            // baris yang sudah tidak ada hanya akan membuat penyuntingan gagal
            // berulang kali tanpa ada yang bisa memperbaikinya.
            $table->foreignId('callback_request_id')->constrained()->cascadeOnDelete();

            $table->string('chat_id', 32);
            $table->unsignedBigInteger('message_id');

            $table->timestamps();

            // Satu salinan per chat per permintaan. Tanpa ini, pengiriman yang
            // entah bagaimana terulang akan menumpuk baris, dan penyuntingan
            // dijalankan berkali-kali untuk pesan yang sama.
            $table->unique(['callback_request_id', 'chat_id'], 'telegram_pesan_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_pesan_callback');
        Schema::dropIfExists('telegram_grup');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dua tabel untuk notifikasi callback lewat Telegram:
 * daftar penerimanya, dan catatan salinan pesan yang sudah terkirim.
 *
 * KENAPA TABEL, BUKAN SEKADAR DAFTAR DI .env
 * Penerimanya berganti jauh lebih sering daripada pengaturan lain: satu orang
 * cuti, satu orang masuk, satu orang ganti ponsel. Menaruhnya di .env berarti
 * tiap pergantian menuntut File Manager cPanel dan penghapusan cache config —
 * langkah yang mudah terlewat, dan yang terlewat berarti notifikasi berhenti
 * sampai ke orang yang seharusnya menerimanya.
 *
 * KENAPA chat_id BERTIPE STRING
 * Chat id Telegram memang bilangan bulat, tetapi untuk grup dan supergrup ia
 * negatif dan panjang (-100 diikuti sepuluh digit atau lebih). Disimpan sebagai
 * teks, tidak ada risiko terpotong diam-diam di mesin atau driver mana pun, dan
 * perbandingannya tetap persis sebab nilainya tidak pernah dihitung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_penerima', function (Blueprint $table) {
            $table->id();

            // Unik: satu chat tidak boleh terdaftar dua kali. Tanpa ini, orang
            // yang mengirim /daftar dua kali akan menerima tiap notifikasi
            // sebanyak dua kali, dan tidak ada yang terlihat salah.
            $table->string('chat_id', 32)->unique();

            // Nama dari profil Telegram-nya, hanya untuk dikenali di panel.
            // Boleh kosong: akun Telegram tidak wajib punya nama tampilan.
            $table->string('nama', 100)->nullable();
            $table->string('username', 100)->nullable();

            /*
             | Dimatikan, bukan dihapus.
             |
             | Penerima yang dihapus bisa mendaftar lagi kapan saja selama ia
             | masih tahu kodenya. Yang dinonaktifkan tetap tercatat, sehingga
             | /daftar darinya ditolak sampai ada yang menyalakannya kembali
             | dari panel — itu bedanya antara "sedang tidak bertugas" dan
             | "tidak berhak".
             */
            $table->boolean('aktif')->default(true);

            // Kapan terakhir bot berhasil mengirim ke chat ini. Chat yang sudah
            // lama tidak bisa dikirimi — botnya diblokir, atau akunnya dihapus —
            // hanya terlihat dari sini; Telegram tidak memberi tahu dengan cara
            // lain selain menolak pengiriman berikutnya.
            $table->timestamp('terakhir_kirim_pada')->nullable();
            $table->text('galat_terakhir')->nullable();

            $table->timestamps();
        });

        /*
        | Catatan salinan pesan yang sudah terkirim.
        |
        | KENAPA PERLU DICATAT
        | Satu permintaan callback dikirim ke semua penerima aktif, jadi ada
        | beberapa salinan pesan yang sama di beberapa ponsel. Saat salah satu
        | menekan "Sudah dihubungi", Telegram hanya memberi tahu salinan MANA
        | yang ditekan — salinan di ponsel lain tetap memperlihatkan tombol yang
        | seakan masih perlu ditekan. Dua orang lalu menghubungi orang yang sama,
        | dan itu persis yang ingin dicegah oleh tombolnya.
        |
        | Dengan chat_id dan message_id tersimpan, satu penekanan bisa
        | memperbarui seluruh salinannya sekaligus.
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
        Schema::dropIfExists('telegram_penerima');
    }
};

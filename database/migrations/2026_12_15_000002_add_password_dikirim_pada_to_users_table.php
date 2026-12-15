<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda kapan password akun terakhir dikirim ke pemiliknya.
 *
 * Sebelum ini tidak ada cara mengetahui akun mana yang sudah mengambil
 * passwordnya. Tabel users hanya menyimpan hash, dan hash selalu terisi —
 * akun hasil impor pun punya hash buangan yang tidak cocok dengan password
 * mana pun. Jadi "sudah punya password" dan "belum" tampak sama persis dari
 * basis data.
 *
 * Log Email bisa menjawabnya, tetapi hanya untuk kejadian setelah tabel itu
 * dibuat, dan barisnya kelak mungkin dibersihkan. Kolom ini menyimpan
 * jawabannya pada barisnya sendiri, jadi tetap ada selama akunnya ada dan
 * bisa dihitung dengan satu query.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('password_dikirim_pada')->nullable()->after('terakhir_login_pada');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_dikirim_pada');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom email pada permintaan dihubungi.
 *
 * Form di beranda hanya menanyakan satu isian kontak — "No. WhatsApp atau
 * Email" — sehingga yang tersimpan bisa salah satunya saja, dan admin tidak
 * punya jalan kedua kalau yang satu itu tidak bisa dihubungi.
 *
 * Halaman Minta Dihubungi menanyakan keduanya terpisah: nomornya masuk ke
 * `kontak` seperti sebelumnya, emailnya ke kolom ini. Boleh kosong, sebab
 * permintaan dari form beranda memang tidak pernah menyertakannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('callback_requests', 'email')) {
                $table->string('email', 100)->nullable()->after('kontak');
            }
        });
    }

    public function down(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            if (Schema::hasColumn('callback_requests', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};

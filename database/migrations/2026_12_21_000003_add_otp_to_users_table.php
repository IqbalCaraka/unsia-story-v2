<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi dua langkah untuk akun Super Admin.
 *
 * Tiga kolom, dan masing-masing menjawab pertanyaan berbeda:
 *
 *   otp_rahasia            kunci bersama dengan aplikasi autentikator
 *   otp_dikonfirmasi_pada  sudah terbukti bekerja, atau baru setengah dipasang
 *   otp_pemulihan          jalan masuk kalau ponselnya hilang
 *
 * KENAPA ADA KOLOM "DIKONFIRMASI" TERSENDIRI
 *
 * Rahasia yang sudah dibuat tetapi belum pernah diuji dengan kode sungguhan
 * BELUM BOLEH diberlakukan. Kalau ia langsung berlaku, orang yang salah
 * memindai QR atau jam ponselnya meleset akan terkunci di luar akunnya sendiri
 * pada percobaan masuk berikutnya — dan tidak ada Terminal di server untuk
 * membatalkannya.
 *
 * Dengan kolom ini, pemasangannya baru berlaku sesudah satu kode benar diketik.
 *
 * TEXT untuk otp_rahasia karena isinya DISIMPAN TERENKRIPSI. Rahasia TOTP yang
 * tersimpan polos membuat seluruh lapisan ini sia-sia: siapa pun yang memegang
 * dump basis data bisa membuat kode yang sah sendiri, dan password yang bocor
 * jadi cukup untuk masuk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('otp_rahasia')->nullable()->after('password');
            $table->timestamp('otp_dikonfirmasi_pada')->nullable()->after('otp_rahasia');

            // Daftar kode pemulihan, disimpan sebagai JSON berisi hash-nya —
            // bukan kodenya sendiri. Kalau basis datanya bocor, kode pemulihan
            // yang tersimpan polos sama saja dengan password cadangan yang
            // tertulis di sebelah pintu.
            $table->text('otp_pemulihan')->nullable()->after('otp_dikonfirmasi_pada');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['otp_rahasia', 'otp_dikonfirmasi_pada', 'otp_pemulihan']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jalur WhatsApp untuk pencairan e-wallet dihapus.
 *
 * E-wallet kini menanyakan nomor teleponnya langsung di formulir, sama seperti
 * bank menanyakan nomor rekening, jadi tidak ada lagi yang perlu ditanyakan
 * lewat chat — dan penanda "kapan chat dibuka" kehilangan maknanya.
 *
 * Kolomnya dibuang, bukan dibiarkan menganggur: kolom yang tidak lagi diisi
 * siapa pun akan terbaca seperti data yang hilang oleh orang yang membukanya
 * setahun lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengajuan_cashback', 'wa_dibuka_pada')) {
            return;
        }

        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->dropColumn('wa_dibuka_pada');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->timestamp('wa_dibuka_pada')->nullable()->after('bukti_nama');
        });
    }
};

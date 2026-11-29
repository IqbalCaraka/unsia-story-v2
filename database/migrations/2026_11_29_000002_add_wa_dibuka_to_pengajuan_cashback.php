<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menandai kapan mahasiswa membuka chat WhatsApp untuk pengajuan e-wallet.
 *
 * Pengajuan e-wallet tidak bisa dicairkan sampai admin tahu nomor e-wallet
 * mahasiswa, dan nomor itu hanya didapat lewat chat. Tanpa penanda ini admin
 * tidak bisa membedakan "menunggu dihubungi" dari "mahasiswanya belum
 * menghubungi sama sekali", padahal keduanya menuntut tindakan berbeda.
 *
 * Namanya "dibuka", bukan "terkirim", dan itu disengaja: wa.me hanya membuka
 * WhatsApp dengan pesan sudah terketik — tombol kirimnya tetap ditekan
 * manusia, dan situs tidak punya cara mengetahui apakah itu terjadi. Menamai
 * kolom ini "terkirim" akan membuat admin memercayai sesuatu yang tidak
 * pernah kita ketahui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->timestamp('wa_dibuka_pada')->nullable()->after('bukti_nama');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->dropColumn('wa_dibuka_pada');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memperlebar rpl_leads.whatsapp supaya muat menampung nomor terenkripsi.
 *
 * Nomor polos seperti "081234567890" cukup 12 aksara. Hasil enkripsinya sekitar
 * 250 aksara: muatan Laravel berisi IV, nilai, dan MAC yang dibungkus JSON lalu
 * disandikan base64.
 *
 * Kolomnya semula VARCHAR(20). Tanpa pelebaran ini MySQL akan MEMOTONG
 * ciphertext-nya di aksara ke-20 — dan nomor yang terpotong tidak bisa
 * didekripsi lagi selamanya. Pada mode non-strict ia dipotong DIAM-DIAM, tanpa
 * galat apa pun: unggahan tampak berhasil, dan kerusakannya baru ketahuan saat
 * ada yang mencoba membaca nomornya.
 *
 * TEXT, bukan VARCHAR(255): ukuran muatan bisa bertambah kalau Laravel suatu
 * saat mengganti algoritma atau menambah ruas pada bungkusnya, dan batas yang
 * pas-pasan hari ini akan memotong diam-diam di kemudian hari.
 *
 * Isinya TIDAK diubah di sini. Baris lama tetap polos dan tetap terbaca berkat
 * App\Casts\NomorTerenkripsi; mengenkripsinya butuh kunci aplikasi, yang tidak
 * bisa dijangkau dari migrasi SQL mana pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rpl_leads', function (Blueprint $table) {
            $table->text('whatsapp')->change();
        });
    }

    /**
     * Dikembalikan ke VARCHAR(20) HANYA kalau isinya masih muat.
     *
     * Menyempitkan kolom yang berisi ciphertext akan memotongnya, dan nomor
     * yang terpotong hilang untuk selamanya. Lebih baik migrasi ini menolak
     * turun daripada membuang data tanpa bisa dibatalkan.
     */
    public function down(): void
    {
        $terlaluPanjang = \Illuminate\Support\Facades\DB::table('rpl_leads')
            ->whereRaw('LENGTH(whatsapp) > 20')
            ->count();

        if ($terlaluPanjang > 0) {
            throw new \RuntimeException(
                "Ada {$terlaluPanjang} nomor yang lebih panjang dari 20 aksara — "
                .'kemungkinan masih terenkripsi. Dekripsi dulu sebelum menyempitkan kolomnya, '
                .'kalau tidak nomornya akan terpotong dan hilang selamanya.'
            );
        }

        Schema::table('rpl_leads', function (Blueprint $table) {
            $table->string('whatsapp', 20)->change();
        });
    }
};

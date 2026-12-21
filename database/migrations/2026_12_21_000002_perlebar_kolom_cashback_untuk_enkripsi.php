<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memperlebar kolom cashback supaya muat menampung nilai terenkripsi.
 *
 * Nomor rekening dan nama pemiliknya cukup belasan sampai puluhan aksara. Hasil
 * enkripsinya sekitar 250 aksara: muatan Laravel berisi IV, nilai, dan MAC yang
 * dibungkus JSON lalu disandikan base64.
 *
 *   nomor      varchar(50)  -> text
 *   atas_nama  varchar(150) -> text
 *
 * Tanpa pelebaran ini MySQL akan MEMOTONG ciphertext-nya, dan nilai yang
 * terpotong tidak bisa didekripsi lagi selamanya. Pada mode non-strict ia
 * dipotong DIAM-DIAM, tanpa galat apa pun.
 *
 * log_cashback.catatan TIDAK ikut diubah: kolomnya sudah TEXT sejak dibuat.
 *
 * Isinya tidak diubah di sini. Baris lama tetap tersimpan polos dan tetap
 * terbaca berkat App\Casts\TerenkripsiLunak; mengenkripsinya butuh kunci
 * aplikasi, yang tidak bisa dijangkau dari migrasi SQL mana pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->text('nomor')->nullable()->change();
            $table->text('atas_nama')->change();
        });
    }

    /**
     * Menolak turun kalau isinya tidak lagi muat.
     *
     * Menyempitkan kolom yang berisi ciphertext akan memotongnya, dan nilai yang
     * terpotong hilang untuk selamanya. Lebih baik migrasi ini gagal daripada
     * membuang data tanpa bisa dibatalkan.
     */
    public function down(): void
    {
        foreach (['nomor' => 50, 'atas_nama' => 150] as $kolom => $batas) {
            $lewat = DB::table('pengajuan_cashback')
                ->whereRaw("LENGTH({$kolom}) > {$batas}")
                ->count();

            if ($lewat > 0) {
                throw new \RuntimeException(
                    "Ada {$lewat} nilai pada kolom {$kolom} yang lebih panjang dari {$batas} aksara — "
                    .'kemungkinan masih terenkripsi. Dekripsi dulu sebelum menyempitkan kolomnya.'
                );
            }
        }

        Schema::table('pengajuan_cashback', function (Blueprint $table) {
            $table->string('nomor', 50)->nullable()->change();
            $table->string('atas_nama', 150)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berkas bukti yang berlaku pada tiap peristiwa, disimpan di barisnya sendiri.
 *
 * Sebelumnya hanya pengajuan yang menyimpan bukti, dan hanya SATU: bukti
 * terakhir. Saat admin mengganti bukti yang salah unggah, berkas lamanya
 * dihapus dari disk — sehingga yang justru ingin diperiksa saat ada sengketa,
 * yaitu bukti yang semula dilampirkan, tidak ada lagi. Lognya menyebutkan
 * namanya, tetapi nama berkas tanpa berkasnya bukan bukti apa pun.
 *
 * Dengan kolom ini tiap peristiwa menunjuk bukti yang berlaku saat itu, dan
 * rantainya utuh: bukti awal tetap tersimpan dan tetap bisa dibuka, walau
 * pengajuannya kini memakai bukti pengganti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_cashback', function (Blueprint $table) {
            if (! Schema::hasColumn('log_cashback', 'bukti_path')) {
                $table->string('bukti_path')->nullable()->after('catatan');
            }

            if (! Schema::hasColumn('log_cashback', 'bukti_nama')) {
                $table->string('bukti_nama')->nullable()->after('bukti_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('log_cashback', function (Blueprint $table) {
            foreach (['bukti_path', 'bukti_nama'] as $kolom) {
                if (Schema::hasColumn('log_cashback', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};

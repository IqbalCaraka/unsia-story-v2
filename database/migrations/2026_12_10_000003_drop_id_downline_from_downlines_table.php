<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Membuang kolom `id_downline`.
 *
 * Kolom itu menyimpan hal yang sama dua kali: `kode_downline` dibentuk sebagai
 * "DL" + `id_downline`, sehingga angkanya selalu terbaca di dalam kodenya.
 * Menyimpannya terpisah hanya menambah satu nilai yang harus dijaga tetap
 * sejalan, dan tidak ada yang bisa dilakukan dengan angkanya yang tidak bisa
 * dilakukan dengan kodenya.
 *
 * Tidak ada data yang hilang: DL48217390 tetap mengandung 48217390. Kalau
 * migrasi ini dibalik, kolomnya diisi ulang dari kodenya.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Indeksnya dilepas lebih dulu dan dalam panggilan terpisah. SQLite —
        // yang dipakai saat pengujian — menolak membuang kolom yang masih
        // terikat indeks, dan menggabungkan keduanya dalam satu closure tidak
        // menjamin urutan perintah yang dihasilkan.
        Schema::table('downlines', function (Blueprint $table) {
            $table->dropUnique('downlines_id_downline_unique');
        });

        Schema::table('downlines', function (Blueprint $table) {
            $table->dropColumn('id_downline');
        });
    }

    public function down(): void
    {
        Schema::table('downlines', function (Blueprint $table) {
            $table->char('id_downline', 8)->nullable()->after('user_id');
        });

        // Diisi ulang dari kodenya: "DL48217390" -> "48217390". Dikerjakan
        // lewat SUBSTRING, bukan diambil satu per satu ke PHP, supaya tabel
        // sebesar apa pun selesai dalam satu perintah.
        $awalan = \App\Models\Downline::AWALAN_KODE;
        DB::table('downlines')->update([
            'id_downline' => DB::raw('SUBSTR(kode_downline, '.(strlen($awalan) + 1).')'),
        ]);

        Schema::table('downlines', function (Blueprint $table) {
            $table->char('id_downline', 8)->nullable(false)->change();
            $table->unique('id_downline');
        });
    }
};

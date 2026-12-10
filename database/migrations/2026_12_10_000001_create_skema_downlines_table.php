<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema downline: jenis kemitraan beserta besar pendapatan per mahasiswa.
 *
 * Dibuat sebagai tabel, bukan daftar tetap di kode, supaya superadmin bisa
 * menambah jenis baru dan mengubah nominalnya sendiri tanpa menunggu kode
 * diubah dan disebarkan ulang.
 *
 * Nominalnya disimpan sebagai integer rupiah penuh (bukan desimal): tidak ada
 * sen dalam rupiah, dan integer tidak punya galat pembulatan seperti float.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skema_downlines', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->text('deskripsi')->nullable();

            // Pendapatan downline untuk SATU mahasiswa. Potensi pendapatannya
            // adalah nilai ini dikali jumlah calon yang ia input.
            $table->unsignedInteger('uang_pendapatan')->default(0);

            // Skema lama dinonaktifkan, bukan dihapus: downline yang sudah
            // terlanjur memakainya tetap punya acuan nominal.
            $table->boolean('aktif')->default(true);

            $table->timestamps();
        });

        Schema::table('downlines', function (Blueprint $table) {
            // Boleh kosong: downline yang sudah ada sebelum fitur ini belum
            // punya skema, dan superadmin menetapkannya belakangan. Kalau
            // skemanya dihapus, downline-nya tidak ikut terhapus — kolomnya
            // dikosongkan supaya datanya tidak hilang diam-diam.
            $table->foreignId('skema_downline_id')
                ->nullable()
                ->after('user_id')
                ->constrained('skema_downlines')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('downlines', function (Blueprint $table) {
            $table->dropForeign(['skema_downline_id']);
            $table->dropColumn('skema_downline_id');
        });

        Schema::dropIfExists('skema_downlines');
    }
};

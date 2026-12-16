<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TABEL INI SUDAH TIDAK DIPAKAI.
 *
 * Fitur "Pengajuan Perubahan NIM" dihentikan pada 16 Desember 2026: form di
 * halaman profil, menu Pengajuan NIM di panel, model, dan route-nya dihapus.
 * NIM sekarang hanya bisa diubah admin lewat Panel > Pengguna.
 *
 * Migrasinya sengaja tidak dihapus dan tabelnya sengaja tidak di-drop. Baris
 * yang sudah telanjur masuk adalah catatan permintaan mahasiswa yang pernah
 * ada, dan menghapus berkas ini hanya akan membuat basis data produksi tidak
 * cocok lagi dengan riwayat migrasi. Biarkan saja: tidak ada kode yang
 * menyentuhnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_ubah_nim', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nim_lama', 20)->nullable();
            $table->string('nim_baru', 20);
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_ubah_nim');
    }
};

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjar extends Model
{
    protected $table = 'tahun_ajar';

    protected $fillable = ['ganjil_genap', 'tahun_ajar', 'nominal_cashback', 'kalender', 'kalender_aktif'];

    protected function casts(): array
    {
        return [
            'nominal_cashback' => 'decimal:2',
            'kalender_aktif' => 'boolean',
        ];
    }

    /**
     * Kalender akademiknya siap dibaca publik.
     *
     * Dua syarat, bukan satu. Penanda aktif tanpa berkas menghasilkan penampil
     * kosong, dan berkas tanpa penanda aktif memang sengaja belum diumumkan —
     * keduanya harus terpenuhi bersama.
     */
    public function kalenderTayang(): bool
    {
        return $this->kalender_aktif && $this->punyaKalender();
    }

    /**
     * Berkasnya benar-benar ada di server.
     *
     * Diperiksa, bukan dipercaya dari isi kolomnya: berkas bisa terhapus saat
     * bersih-bersih folder atau tidak ikut terbawa saat pindah hosting,
     * sementara barisnya di basis data tetap menunjuk ke sana.
     */
    public function punyaKalender(): bool
    {
        return $this->kalender !== null && is_file(public_path($this->kalender));
    }

    /** Nama berkas yang diterima pengunjung saat mengunduh. */
    public function namaUnduhanKalender(): string
    {
        return 'Kalender-Akademik-UNSIA-'
            . str_replace('/', '-', (string) $this->tahun_ajar)
            . '-' . ucfirst((string) $this->ganjil_genap) . '.pdf';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function pengajuanCashback(): HasMany
    {
        return $this->hasMany(PengajuanCashback::class);
    }

    /** Periode dianggap membuka cashback kalau nominalnya di atas nol. */
    public function cashbackDibuka(): bool
    {
        return (float) $this->nominal_cashback > 0;
    }

    public function getNominalRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->nominal_cashback, 0, ',', '.');
    }

    /**
     * Label siap tampil, mis. "2025/2026 Ganjil".
     */
    public function getLabelAttribute(): string
    {
        return $this->tahun_ajar . ' ' . ucfirst($this->ganjil_genap);
    }
}

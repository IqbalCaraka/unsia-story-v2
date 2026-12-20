<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kalender akademik satu tahun ajar.
 *
 * Kuncinya tahun ajar SAJA ("2026/2027"), tanpa semester, karena satu berkas
 * memuat ganjil dan genap sekaligus. Itulah sebabnya ia tidak menempel di tabel
 * tahun_ajar, yang justru memisahkan keduanya jadi dua baris.
 */
class KalenderAkademik extends Model
{
    protected $table = 'kalender_akademik';

    protected $fillable = ['tahun_ajar', 'berkas', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /**
     * Nilai bawaan juga disebut di sini, bukan hanya di basis data.
     *
     * Objek yang baru dibuat belum tahu apa-apa soal default kolom sampai
     * dibaca ulang, sehingga tayang() pada hasil create() akan membaca null.
     */
    protected $attributes = [
        'aktif' => false,
    ];

    /**
     * Siap dibaca publik.
     *
     * Dua syarat, bukan satu. Penanda aktif tanpa berkas menghasilkan penampil
     * kosong, dan berkas tanpa penanda aktif memang sengaja belum diumumkan.
     */
    public function tayang(): bool
    {
        return $this->aktif && $this->punyaBerkas();
    }

    /**
     * Berkasnya benar-benar ada di server.
     *
     * Diperiksa, bukan dipercaya dari isi kolomnya: berkas bisa terhapus saat
     * bersih-bersih folder atau tidak ikut terbawa saat pindah hosting,
     * sementara barisnya tetap menunjuk ke sana.
     */
    public function punyaBerkas(): bool
    {
        return $this->berkas !== null && is_file(public_path($this->berkas));
    }

    /** Nama berkas yang diterima pengunjung saat mengunduh. */
    public function namaUnduhan(): string
    {
        return 'Kalender-Akademik-UNSIA-' . str_replace('/', '-', (string) $this->tahun_ajar) . '.pdf';
    }

    /** "Kalender Akademik 2026/2027" — nama siap tampil. */
    public function getJudulAttribute(): string
    {
        return 'Kalender Akademik ' . $this->tahun_ajar;
    }

    /** Yang ditayangkan, terbaru lebih dulu. */
    public function scopeTayangTerbaru($query)
    {
        return $query->where('aktif', true)
            ->whereNotNull('berkas')
            ->orderByDesc('tahun_ajar');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

/**
 * Jenis kemitraan downline beserta besar pendapatan per mahasiswa.
 */
#[Fillable(['nama', 'deskripsi', 'uang_pendapatan', 'aktif'])]
class SkemaDownline extends Model
{
    protected $table = 'skema_downlines';

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'uang_pendapatan' => 'integer',
        ];
    }

    public function downlines(): HasMany
    {
        return $this->hasMany(Downline::class);
    }

    /**
     * Seluruh calon mahasiswa yang didata oleh downline berskema ini.
     *
     * Lewat relasi tembus, bukan dikumpulkan di PHP: dengan begini jumlahnya
     * bisa dihitung basis data lewat withCount(), tanpa menarik satu pun baris
     * calon ke memori hanya untuk dihitung.
     */
    public function calonMahasiswa(): HasManyThrough
    {
        return $this->hasManyThrough(
            CalonMahasiswa::class,
            Downline::class,
            'skema_downline_id',  // kunci asing di tabel downlines
            'downline_id',        // kunci asing di tabel calon_mahasiswa
            'id',                 // kunci lokal di skema_downlines
            'id',                 // kunci lokal di downlines
        );
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /** "Rp 75.000" — satu tempat, supaya tidak ada format yang berbeda sendiri. */
    public function pendapatanRupiah(): string
    {
        return 'Rp '.number_format($this->uang_pendapatan, 0, ',', '.');
    }

    /**
     * Deskripsi yang sudah dijadikan HTML.
     *
     * Disimpan sebagai Markdown, bukan HTML. Alasannya dua:
     *
     * 1. Konsisten di mana pun ditampilkan. Satu teks sumber, satu penerjemah;
     *    tidak ada halaman yang kebetulan merendernya dengan cara berbeda.
     * 2. Aman. html_input=escape membuat tag HTML yang terlanjur diketik
     *    tampil sebagai teks biasa, bukan dijalankan — jadi isian ini tidak
     *    bisa menyelundupkan <script> ke halaman mana pun yang menampilkannya,
     *    sekarang maupun nanti.
     *
     * Dipanggil dengan {!! !!} di Blade. Itu aman HANYA karena kedua pilihan
     * di atas; jangan diganti ke html_input=allow.
     */
    public function deskripsiHtml(): string
    {
        if (blank($this->deskripsi)) {
            return '';
        }

        return Str::markdown($this->deskripsi, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    public function statusLabel(): string
    {
        return $this->aktif ? 'Aktif' : 'Tidak Aktif';
    }
}

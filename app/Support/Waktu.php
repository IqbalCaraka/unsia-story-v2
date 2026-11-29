<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Menampilkan waktu dalam zona setempat.
 *
 * Waktu disimpan dalam UTC, sedangkan pembacanya di Indonesia. Tanpa
 * penerjemahan ini sebuah pengajuan yang masuk pukul 14:03 WIB tampil sebagai
 * 07:03 — dan justru makin menyesatkan begitu detiknya ikut ditampilkan,
 * sebab angka yang terlihat rinci terasa lebih bisa dipercaya.
 */
class Waktu
{
    /** "29 Nov 2026 14:03:27 WIB" */
    public static function lengkap(DateTimeInterface|string|null $waktu): string
    {
        return self::format($waktu, 'd M Y H:i:s', true);
    }

    /** "29 Nov 2026 14:03 WIB" */
    public static function jam(DateTimeInterface|string|null $waktu): string
    {
        return self::format($waktu, 'd M Y H:i', true);
    }

    /** "29 Nov 2026" — tanpa label, karena tanggal saja tidak ambigu. */
    public static function tanggal(DateTimeInterface|string|null $waktu): string
    {
        return self::format($waktu, 'd M Y', false);
    }

    /**
     * Waktu kosong dipulangkan sebagai tanda pisah, bukan string kosong:
     * sel yang benar-benar kosong terbaca seperti tampilan yang rusak,
     * sedangkan "—" jelas berarti memang belum ada isinya.
     */
    public static function format(DateTimeInterface|string|null $waktu, string $pola, bool $berlabel): string
    {
        if ($waktu === null || $waktu === '') {
            return '—';
        }

        // translatedFormat, bukan format: format() selalu memulangkan nama
        // bulan dalam bahasa Inggris, sehingga "Des" tertulis "Dec" di
        // tengah halaman yang seluruhnya berbahasa Indonesia.
        $hasil = Carbon::parse($waktu)
            ->timezone(config('waktu.zona', 'Asia/Jakarta'))
            ->locale(config('waktu.lokal', 'id'))
            ->translatedFormat($pola);

        return $berlabel ? $hasil.' '.config('waktu.label', 'WIB') : $hasil;
    }
}

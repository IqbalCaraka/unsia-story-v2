<?php

namespace App\Support;

/**
 * Nomor telepon Indonesia, dirapikan untuk dipakai tautan WhatsApp.
 *
 * Orang menuliskan nomornya dengan sangat beragam: "0813-3333-1686",
 * "+62 813 3333 1686", "62813331686". Ketiganya nomor yang sama, dan tautan
 * wa.me hanya menerima satu bentuk — angka saja, berawalan kode negara, tanpa
 * nol di depan.
 *
 * Membuang non-digit saja tidak cukup: "08133331686" akan menjadi
 * wa.me/08133331686, yang bukan nomor mana pun. Itulah yang dipakai panel
 * admin sebelum ini, sehingga tombol WhatsApp di sana tidak pernah membuka
 * percakapan untuk nomor yang ditulis berawalan nol — yaitu hampir semuanya.
 */
class Telepon
{
    private const KODE_NEGARA = '62';

    /**
     * Bentuk internasional tanpa tanda baca: "6281333331686".
     *
     * Mengembalikan null kalau yang tersisa bukan nomor yang masuk akal.
     * Nomor Indonesia terpendek sekitar 9 digit setelah kode negara, dan
     * tautan ke nomor yang mustahil hanya menghasilkan halaman galat
     * WhatsApp — lebih baik tombolnya tidak ditampilkan sejak awal.
     */
    public static function internasional(?string $nomor): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if ($angka === '' || $angka === null) {
            return null;
        }

        // Nol di depan diganti kode negara: 0813... -> 62813...
        if (str_starts_with($angka, '0')) {
            $angka = self::KODE_NEGARA . substr($angka, 1);
        } elseif (! str_starts_with($angka, self::KODE_NEGARA)) {
            // Ditulis tanpa nol dan tanpa kode negara: 813... -> 62813...
            $angka = self::KODE_NEGARA . $angka;
        }

        // 62 + 9 digit terpendek, 62 + 13 digit terpanjang.
        if (strlen($angka) < 11 || strlen($angka) > 15) {
            return null;
        }

        return $angka;
    }

    /** Tautan wa.me, atau null kalau nomornya tidak bisa dipakai. */
    public static function tautanWa(?string $nomor, ?string $pesan = null): ?string
    {
        $angka = self::internasional($nomor);

        if ($angka === null) {
            return null;
        }

        return 'https://wa.me/' . $angka
            . ($pesan ? '?text=' . rawurlencode($pesan) : '');
    }
}

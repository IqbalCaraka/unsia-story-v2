<?php

namespace App\Support;

/**
 * Kode sekali pakai berbasis waktu (TOTP), RFC 6238.
 *
 * Ditulis sendiri, BUKAN memakai pustaka, karena pustaka baru tidak bisa sampai
 * ke server: folder vendor tidak ikut di repositori, .cpanel.yml tidak
 * menjalankan composer install, dan hosting yang dipakai tidak punya akses
 * Terminal untuk menjalankannya di sana.
 *
 * Standarnya terbuka dan sudah mapan, jadi kodenya tetap cocok dengan Google
 * Authenticator, Authy, Microsoft Authenticator, dan aplikasi mana pun yang
 * mengikuti RFC 6238. Yang dipakai adalah pengaturan bawaan semua aplikasi itu:
 * SHA-1, 6 digit, jendela 30 detik.
 *
 * SHA-1 di sini BUKAN kelemahan. Yang dipersoalkan pada SHA-1 adalah tabrakan
 * pada tanda tangan digital; TOTP memakainya di dalam HMAC, yang tidak
 * bergantung pada sifat itu. Mengubahnya ke SHA-256 justru membuat kodenya
 * ditolak aplikasi autentikator bawaan.
 */
class Totp
{
    /** Panjang kode, mengikuti bawaan aplikasi autentikator. */
    private const DIGIT = 6;

    /** Umur satu kode, dalam detik. */
    private const JENDELA = 30;

    /** Abjad Base32 RFC 4648 — yang dipakai semua aplikasi autentikator. */
    private const ABJAD = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Rahasia baru, 32 aksara Base32 (160 bit).
     *
     * random_bytes, bukan rand atau mt_rand: keduanya bisa ditebak kalau
     * keadaan awalnya diketahui, dan rahasia yang bisa ditebak membuat seluruh
     * lapisan ini tidak ada gunanya.
     */
    public static function rahasiaBaru(): string
    {
        // 20 bita = 160 bit = tepat 32 aksara Base32, tanpa sisa dan tanpa
        // bantalan. Itu pula panjang kunci yang dianjurkan RFC 4226.
        return self::encodeBase32(random_bytes(20));
    }

    /**
     * Base32 RFC 4648, dikemas lima bit per aksara.
     *
     * Ditulis sebagai pengemasan bit, bukan per bita: cara per bita memboroskan
     * ruang — tiga bit sisa tiap bita harus dibantali menjadi lima, sehingga
     * separuh aksaranya hanya bisa bernilai delapan kemungkinan. Rahasianya
     * tetap sah, tetapi acaknya jauh lebih sedikit daripada yang terlihat.
     */
    private static function encodeBase32(string $bita): string
    {
        $bit = '';

        foreach (str_split($bita) as $b) {
            $bit .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        }

        $hasil = '';

        foreach (str_split($bit, 5) as $lima) {
            if (strlen($lima) === 5) {
                $hasil .= self::ABJAD[bindec($lima)];
            }
        }

        return $hasil;
    }

    /**
     * Kode yang berlaku pada satu titik waktu.
     *
     * @param  int|null  $waktu  Stempel waktu Unix; null berarti sekarang.
     */
    public static function kode(string $rahasia, ?int $waktu = null): string
    {
        $langkah = intdiv($waktu ?? time(), self::JENDELA);

        $pesan = pack('N*', 0, $langkah);          // 8 bita, big-endian
        $hmac = hash_hmac('sha1', $pesan, self::decodeBase32($rahasia), true);

        // Pemotongan dinamis: empat bita yang diambil ditentukan oleh nibble
        // terakhir hmac-nya sendiri.
        $geser = ord($hmac[19]) & 0x0F;
        $angka = (
            ((ord($hmac[$geser]) & 0x7F) << 24)
            | (ord($hmac[$geser + 1]) << 16)
            | (ord($hmac[$geser + 2]) << 8)
            | ord($hmac[$geser + 3])
        ) % (10 ** self::DIGIT);

        return str_pad((string) $angka, self::DIGIT, '0', STR_PAD_LEFT);
    }

    /**
     * Apakah kode yang diketik cocok.
     *
     * TOLERANSI SATU LANGKAH ke belakang dan ke depan, jadi kode diterima dalam
     * rentang sekitar 90 detik. Bukan kelonggaran yang sembrono melainkan
     * keharusan: jam ponsel dan jam server hampir tidak pernah persis sama, dan
     * tanpa toleransi ini sebagian orang tidak akan pernah bisa masuk sama
     * sekali — terutama yang mengetik kodenya di detik-detik terakhir.
     *
     * Perbandingannya memakai hash_equals, bukan ===, supaya lamanya
     * pembandingan tidak membocorkan berapa banyak digit yang sudah benar.
     */
    public static function cocok(string $rahasia, string $kode, int $toleransi = 1): bool
    {
        $kode = preg_replace('/\D/', '', $kode);

        if (strlen((string) $kode) !== self::DIGIT) {
            return false;
        }

        $sekarang = time();

        for ($i = -$toleransi; $i <= $toleransi; $i++) {
            if (hash_equals(self::kode($rahasia, $sekarang + ($i * self::JENDELA)), $kode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Alamat otpauth:// untuk dipindai aplikasi autentikator.
     *
     * Penerbit ditulis DUA KALI — sekali di awal label, sekali sebagai
     * parameter. Begitulah yang diharapkan Google Authenticator: tanpa yang di
     * label, sebagian versinya menampilkan akunnya tanpa nama layanan, dan
     * orang yang punya beberapa akun tidak bisa membedakannya.
     */
    public static function uri(string $rahasia, string $akun, string $penerbit): string
    {
        return 'otpauth://totp/'
            . rawurlencode($penerbit) . ':' . rawurlencode($akun)
            . '?' . http_build_query([
                'secret' => $rahasia,
                'issuer' => $penerbit,
                'algorithm' => 'SHA1',
                'digits' => self::DIGIT,
                'period' => self::JENDELA,
            ]);
    }

    /**
     * Rahasia dipotong per empat aksara supaya enak dibaca saat diketik manual.
     *
     * Dibutuhkan karena memindai QR tidak selalu bisa — misalnya saat panel
     * dibuka dari ponsel yang sama dengan aplikasi autentikatornya.
     */
    public static function rapi(string $rahasia): string
    {
        return trim(chunk_split($rahasia, 4, ' '));
    }

    /** @throws \InvalidArgumentException kalau rahasianya bukan Base32 yang sah. */
    private static function decodeBase32(string $rahasia): string
    {
        $rahasia = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $rahasia));

        if ($rahasia === '') {
            throw new \InvalidArgumentException('Rahasia TOTP kosong atau bukan Base32.');
        }

        $bit = '';

        foreach (str_split($rahasia) as $aksara) {
            $bit .= str_pad(decbin(strpos(self::ABJAD, $aksara)), 5, '0', STR_PAD_LEFT);
        }

        $hasil = '';

        foreach (str_split($bit, 8) as $delapan) {
            if (strlen($delapan) === 8) {
                $hasil .= chr(bindec($delapan));
            }
        }

        return $hasil;
    }
}

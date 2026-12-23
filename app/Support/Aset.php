<?php

namespace App\Support;

/**
 * Alamat berkas statis yang berganti sendiri setiap berkasnya disunting.
 *
 * KENAPA ADA
 * public/.htaccess menyuruh peramban menyimpan CSS dan JavaScript selama satu
 * tahun. Itu yang membuat halaman kedua terasa cepat — tetapi tanpa penanda
 * versi, perbaikan apa pun pada style.css tidak akan pernah sampai ke
 * pengunjung yang sudah pernah membuka situs ini. Mereka tidak punya cara
 * untuk tahu ada versi baru, dan kita tidak punya cara untuk memberitahunya.
 *
 * Pembantu ini menempelkan ?v=<waktu-ubah-berkas> ke alamatnya. Berkas
 * disunting -> waktu ubahnya berganti -> alamatnya berganti -> peramban
 * mengambilnya sebagai berkas baru. Tidak ada langkah manual, tidak ada yang
 * perlu diingat saat menyunting CSS.
 *
 * KENAPA WAKTU UBAH, BUKAN NOMOR VERSI YANG DITULIS TANGAN
 * Nomor yang ditulis tangan harus diingat untuk dinaikkan, dan yang lupa
 * menaikkannya baru ketahuan berminggu-minggu kemudian lewat keluhan
 * "tampilannya rusak di HP saya" dari orang yang perambannya masih memegang
 * versi lama. Waktu ubah berkas tidak bisa lupa.
 *
 * KENAPA BUKAN HASH ISI BERKAS
 * Hash menuntut seluruh isi berkas dibaca di setiap permintaan halaman.
 * style.css saja 107 KB, dan ada belasan berkas. Waktu ubah cukup: satu-satunya
 * cara ia tidak berganti sementara isinya berganti adalah kalau waktunya
 * disetel mundur dengan sengaja.
 *
 * KALAU BERKASNYA TIDAK ADA, alamatnya dikembalikan apa adanya tanpa penanda,
 * bukan melempar galat. Tautan yang salah ketik harus berakhir sebagai satu
 * berkas 404 di konsol peramban — bukan sebagai halaman yang gagal dimuat
 * seluruhnya.
 */
class Aset
{
    /**
     * Waktu ubah yang sudah pernah dicari, per jalur berkas.
     *
     * Satu halaman memanggil pembantu ini belasan kali, dan tata letak admin
     * memanggil berkas yang sama dengan tata letak publik. Tanpa ingatan ini,
     * berkas yang sama di-stat berulang kali dalam satu permintaan.
     *
     * @var array<string, string|null>
     */
    private static array $ingatan = [];

    /**
     * Alamat penuh satu berkas statis, lengkap dengan penanda versinya.
     *
     * $jalur relatif terhadap folder public, tanpa garis miring di depan —
     * bentuk yang sama seperti yang diberikan ke asset().
     */
    public static function v(string $jalur): string
    {
        $jalur = ltrim($jalur, '/');

        if (! array_key_exists($jalur, self::$ingatan)) {
            self::$ingatan[$jalur] = self::waktuUbah($jalur);
        }

        $versi = self::$ingatan[$jalur];

        return $versi === null
            ? asset($jalur)
            : asset($jalur).'?v='.$versi;
    }

    /**
     * Mengosongkan ingatan. Dipakai pengujian, bukan kode yang berjalan.
     */
    public static function lupakan(): void
    {
        self::$ingatan = [];
    }

    private static function waktuUbah(string $jalur): ?string
    {
        $penuh = public_path($jalur);

        // is_file() lebih dulu: filemtime() pada berkas yang tidak ada
        // memunculkan peringatan PHP, dan peringatan itu akan ikut tercetak ke
        // dalam HTML di tengah tag <link>.
        if (! is_file($penuh)) {
            return null;
        }

        $waktu = @filemtime($penuh);

        return $waktu === false ? null : (string) $waktu;
    }
}

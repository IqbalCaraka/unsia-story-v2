<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Dari mana pengunjung ini datang.
 *
 * KENAPA ADA
 * Iklan Meta dijalankan per-Ad dengan URL parameter sendiri-sendiri —
 * ref=unsia.my.id_reg, ref=unsia.my.id_konv, ref=unsia.tubel. Tanpa pencatatan
 * di sisi situs, satu-satunya angka yang ada adalah jumlah klik di dasbor
 * Meta; yang tidak pernah terjawab adalah iklan MANA yang benar-benar
 * menghasilkan permintaan callback, dan mana yang hanya menghabiskan anggaran.
 *
 * KENAPA DISIMPAN DI SESI, BUKAN DIBACA SAAT FORMULIR DIKIRIM
 * Pengunjung mendarat di beranda membawa ?ref=..., lalu membaca halaman prodi,
 * lalu membuka /minta-dihubungi. Pada saat formulirnya dikirim, parameter itu
 * sudah lama hilang dari alamat. Yang membaca parameter harus halaman
 * PERTAMA, dan hasilnya dititipkan sampai ada formulir yang terkirim.
 *
 * KENAPA "KLIK IKLAN TERAKHIR YANG MENANG"
 * Kunjungan tanpa parameter apa pun TIDAK menimpa catatan yang sudah ada —
 * orang yang datang dari iklan lalu kembali lagi lewat bookmark tetap tercatat
 * berasal dari iklan itu. Tetapi klik iklan BARU menimpa yang lama, sebab
 * begitulah dasbor iklan menghitungnya, dan angka yang tidak bisa
 * dicocokkan dengan laporan Meta hanya akan melahirkan dua versi kebenaran.
 *
 * BUKAN DATA PRIBADI
 * Yang disimpan hanya label kampanye dan nama host perujuk — tidak ada
 * pengenal perorangan, tidak ada fbclid yang disimpan utuh. Karena itu kolomnya
 * tidak dienkripsi, berbeda dari nomor telepon dan email di tabel yang sama.
 */
class AsalKunjungan
{
    public const KUNCI_SESI = 'asal_kunjungan';

    /**
     * Sepadan dengan lebar kolomnya di basis data.
     *
     * Dipotong di sini, bukan dibiarkan ditolak MySQL. Nilai parameter berasal
     * dari alamat yang diketik siapa saja, dan baris prospek yang gagal
     * tersimpan hanya karena seseorang menempelkan ?ref= sepanjang dua ribu
     * huruf adalah harga yang tidak sepadan untuk sebuah label.
     */
    public const PANJANG_MAKS = 100;

    /** Catatan untuk kunjungan yang tidak membawa jejak apa pun. */
    public const LANGSUNG = 'langsung';

    /**
     * Membaca alamat yang sedang dibuka, lalu menitipkan asalnya ke sesi.
     *
     * Aman dipanggil pada setiap permintaan: yang tidak membawa apa-apa tidak
     * menimpa apa pun.
     */
    public static function tangkap(Request $request): void
    {
        $iklan = self::dariParameter($request);

        if ($iklan !== null) {
            $request->session()->put(self::KUNCI_SESI, $iklan);

            return;
        }

        // Sudah ada catatan sebelumnya — jangan disentuh. Inilah yang menjaga
        // orang yang datang dari iklan lalu kembali lewat bookmark tetap
        // tercatat berasal dari iklan itu.
        if ($request->session()->has(self::KUNCI_SESI)) {
            return;
        }

        $request->session()->put(self::KUNCI_SESI, self::dariPerujuk($request));
    }

    /** Asal kunjungan yang sedang tercatat, kalau ada. */
    public static function label(): ?string
    {
        if (! app()->bound('session.store') || ! session()->isStarted()) {
            return null;
        }

        $label = session(self::KUNCI_SESI);

        return is_string($label) && $label !== '' ? $label : null;
    }

    /**
     * Label kampanye dari parameter alamat, atau null kalau tidak ada.
     *
     * Urutannya disengaja: ref lebih dulu, sebab itulah yang dipasang sendiri
     * di setiap Ad dan karenanya paling tepat menyebut iklan mana. utm_* baru
     * dipakai kalau ref tidak ada, dan penanda klik (fbclid/gclid) menjadi
     * jaring terakhir — ia hanya memberi tahu PLATFORM-nya, bukan iklannya,
     * tetapi itu tetap lebih berguna daripada "langsung".
     */
    private static function dariParameter(Request $request): ?string
    {
        if (($ref = self::ambil($request, 'ref')) !== null) {
            return $ref;
        }

        $sumber = self::ambil($request, 'utm_source');
        $kampanye = self::ambil($request, 'utm_campaign');

        if ($sumber !== null || $kampanye !== null) {
            return 'utm:'.implode('/', array_filter([$sumber, $kampanye]));
        }

        // Penanda klik SENGAJA TIDAK DISIMPAN NILAINYA. fbclid adalah pengenal
        // yang bisa ditelusuri kembali ke satu klik tertentu — menyimpannya
        // berarti menyimpan data perilaku perorangan di tabel yang tidak
        // dirancang untuk itu. Yang dicatat cuma platformnya.
        if ($request->query('fbclid') !== null) {
            return 'meta';
        }

        if ($request->query('gclid') !== null) {
            return 'google-ads';
        }

        return null;
    }

    /** Nama host perujuk, mis. "rujukan:instagram.com". */
    private static function dariPerujuk(Request $request): string
    {
        $perujuk = (string) $request->headers->get('referer');

        if ($perujuk === '') {
            return self::LANGSUNG;
        }

        $host = parse_url($perujuk, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return self::LANGSUNG;
        }

        // Pindah halaman di dalam situs ini sendiri bukan rujukan. Tanpa
        // pemeriksaan ini, setiap pengunjung yang mengeklik tautan apa pun
        // akan tercatat dirujuk oleh unsia.my.id.
        if (self::hostSendiri($host)) {
            return self::LANGSUNG;
        }

        return self::potong('rujukan:'.preg_replace('/^www\./', '', $host));
    }

    private static function hostSendiri(string $host): bool
    {
        $sendiri = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($sendiri) || $sendiri === '') {
            return false;
        }

        $buang = fn (string $h) => strtolower(preg_replace('/^www\./', '', $h));

        return $buang($host) === $buang($sendiri);
    }

    /**
     * Satu nilai parameter, sudah dibersihkan, atau null kalau kosong.
     *
     * HURUF YANG DIIZINKAN DIBATASI. Nilainya berakhir di panel admin dan di
     * dalam pesan Telegram. Keduanya memang sudah meng-escape isinya, jadi ini
     * lapis kedua — tetapi label yang berisi tanda kurung sudut atau baris
     * baru tidak pernah berasal dari iklan sungguhan, dan membuangnya di sini
     * jauh lebih murah daripada mempercayai setiap tempat yang kelak
     * menampilkannya.
     */
    private static function ambil(Request $request, string $nama): ?string
    {
        $nilai = $request->query($nama);

        if (! is_string($nilai)) {
            return null;
        }

        $bersih = preg_replace('/[^A-Za-z0-9._\-\/+ ]/', '', trim($nilai));
        $bersih = trim(preg_replace('/\s+/', ' ', (string) $bersih));

        return $bersih === '' ? null : self::potong($bersih);
    }

    private static function potong(string $nilai): string
    {
        return mb_substr($nilai, 0, self::PANJANG_MAKS);
    }
}

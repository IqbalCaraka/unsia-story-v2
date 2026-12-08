<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Berat gambar yang dikirim ke pengunjung.
 *
 * Beranda pernah memuat sekitar 8 MB gambar — di antaranya favicon 1,1 MB yang
 * dirender 32x32 piksel, dan logo navbar 3,4 MB selebar 3150 piksel untuk
 * ditampilkan 180 piksel. Keduanya ikut di setiap halaman.
 *
 * Kerusakan semacam ini tidak menimbulkan galat apa pun: situsnya jalan, tesnya
 * hijau, hanya saja orang menunggu belasan detik lalu pergi. Satu-satunya cara
 * menjaganya adalah menegakkan batas ukuran di tes.
 *
 * Batas di bawah dipasang longgar — sekitar dua kali ukuran sekarang — supaya
 * ia menangkap kecerobohan nyata (mengunggah ulang berkas kamera) tanpa
 * mengeluh pada perubahan desain yang wajar.
 */
class BeratGambarTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function berkasGambar(): array
    {
        return [
            // berkas => batas KB
            'favicon' => ['favicon.png', 15],
            'logo navbar' => ['logo-unsia-horizontal.jpg', 40],
            'logo halaman' => ['logo-unsia-story.png', 80],
            'maskot' => ['mascot-unsiro.webp', 150],
            'gambar pratinjau tautan' => ['og-image.jpg', 150],
            'poster PMB' => ['poster-pmb-genap-2026-2027.jpg', 400],
            'poster alur' => ['alur-pendaftaran-web.jpg', 500],
        ];
    }

    #[DataProvider('berkasGambar')]
    public function test_gambar_tidak_melebihi_batas(string $nama, int $batasKb): void
    {
        $berkas = public_path('assets/images/' . $nama);

        $this->assertFileExists($berkas, "Gambar {$nama} tidak ada");

        $kb = (int) round(filesize($berkas) / 1024);

        $this->assertLessThanOrEqual($batasKb, $kb,
            "{$nama} berukuran {$kb} KB, melebihi batas {$batasKb} KB. "
            . 'Kecilkan ke ukuran yang benar-benar ditampilkan sebelum memasangnya.');
    }

    /**
     * Gambar pratinjau tautan JUSTRU harus besar.
     *
     * WhatsApp, Facebook, dan LinkedIn memakainya saat tautan dibagikan, dan
     * ukuran bakunya 1200x630. Mengecilkannya bersama yang lain akan membuat
     * pratinjau tautanmu buram atau hilang — kerugian yang tidak terlihat dari
     * situs sendiri.
     */
    public function test_gambar_pratinjau_cukup_besar(): void
    {
        $ukuran = getimagesize(public_path('assets/images/og-image.jpg'));

        $this->assertGreaterThanOrEqual(1200, $ukuran[0],
            'Gambar pratinjau tautan minimal 1200 piksel lebar');
        $this->assertGreaterThanOrEqual(630, $ukuran[1],
            'Gambar pratinjau tautan minimal 630 piksel tinggi');
    }

    /** og:image harus menunjuk gambar pratinjau, bukan logo kecil. */
    public function test_og_image_memakai_gambar_pratinjau(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee(asset('assets/images/og-image.jpg'), false);
    }

    /**
     * Favicon tidak boleh lagi memakai berkas logo besar. Ia dirender 32x32,
     * jadi berkas apa pun di atas beberapa belas KB adalah pemborosan murni
     * yang terjadi di setiap halaman.
     */
    public function test_favicon_memakai_berkas_tersendiri(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match('#<link[^>]*rel="icon"[^>]*>#', $html, $tag);

        $this->assertNotEmpty($tag, 'Tag favicon tidak ditemukan');
        $this->assertStringContainsString('favicon.png', $tag[0]);
    }

    /**
     * Gambar di bawah layar pertama ditunda; yang di atasnya tidak.
     *
     * Menunda gambar yang justru terlihat pertama kali akan memperlambat hal
     * yang paling ingin dipercepat.
     */
    public function test_gambar_bawah_ditunda_dan_gambar_atas_tidak(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match('#<img[^>]*alur-pendaftaran-web\.jpg[^>]*>#s', $html, $bawah);
        $this->assertNotEmpty($bawah, 'Gambar poster alur tidak ditemukan');
        $this->assertStringContainsString('loading="lazy"', $bawah[0],
            'Gambar di bawah layar pertama harus ditunda');

        preg_match('#<img[^>]*alt="Maskot UNSIA"[^>]*>#s', $html, $atas);
        $this->assertNotEmpty($atas, 'Gambar maskot hero tidak ditemukan');
        $this->assertStringNotContainsString('loading="lazy"', $atas[0],
            'Gambar di layar pertama tidak boleh ditunda');
    }

    /**
     * Atribut width dan height mencegah halaman melompat saat gambar selesai
     * dimuat. Lompatan itu bukan sekadar jelek — ia membuat orang salah klik.
     */
    public function test_gambar_utama_menyebut_ukurannya(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        foreach (['mascot-unsiro.webp', 'alur-pendaftaran-web.jpg', 'poster-pmb-genap-2026-2027.jpg'] as $gambar) {
            preg_match('#<img[^>]*'.preg_quote($gambar, '#').'[^>]*>#s', $html, $tag);

            $this->assertNotEmpty($tag, "Tag untuk {$gambar} tidak ditemukan");
            $this->assertMatchesRegularExpression('#width="\d+"#', $tag[0],
                "{$gambar} harus menyebut width");
            $this->assertMatchesRegularExpression('#height="\d+"#', $tag[0],
                "{$gambar} harus menyebut height");
        }
    }

    /**
     * Setiap gambar yang membawa atribut width/height harus punya tinggi
     * otomatis — entah lewat .img-fluid Bootstrap, entah ditulis sendiri.
     *
     * Ini jebakan yang sudah sempat memakan korban. Atribut width dan height
     * dipasang supaya tempat gambar sudah dipesan sebelum ia selesai dimuat.
     * Tetapi kalau CSS membatasi lebarnya tanpa menyetel height:auto,
     * peramban memakai lebar hasil pembatasan itu sambil tetap memaksa tinggi
     * dari atributnya — dan gambarnya terjepit. Logo navbar sempat berubah
     * menjadi hampir bujur sangkar karenanya.
     *
     * Tidak ada galat yang muncul; yang terjadi hanya logo yang gepeng di
     * setiap halaman.
     */
    #[DataProvider('halamanPublik')]
    public function test_gambar_berukuran_tetap_punya_tinggi_otomatis(string $url): void
    {
        $html = $this->get($url)->assertStatus(200)->getContent();

        preg_match_all('#<img[^>]*>#s', $html, $semua);

        $diperiksa = 0;

        foreach ($semua[0] as $tag) {
            // Hanya yang membawa kedua atribut ukuran yang bisa terjepit.
            if (! preg_match('#width="(\d+)"#', $tag, $w)
                || ! preg_match('#height="(\d+)"#', $tag, $h)) {
                continue;
            }

            // Piksel pelacak — 1x1 dan disembunyikan — dilewati. Meta memasang
            // satu di dalam <noscript>; ia bukan gambar yang bisa terlihat
            // terjepit, dan markupnya ditentukan Meta, bukan kita.
            if ((int) $w[1] <= 1 && (int) $h[1] <= 1) {
                continue;
            }

            $diperiksa++;

            $punyaImgFluid = str_contains($tag, 'img-fluid');
            $punyaHeightAuto = (bool) preg_match('#height\s*:\s*auto#i', $tag);

            // Logo navbar tinggi-otomatisnya datang dari aturan .site-logo img
            // di blok gaya navbar, bukan dari atribut pada tagnya sendiri.
            // Keberadaan aturan itu diperiksa, bukan diandaikan — kalau tidak,
            // pengecualian ini akan meloloskan gambar yang memang rusak.
            $logoNavbar = str_contains($tag, 'logo-unsia-horizontal')
                && preg_match('#\.site-logo\s+img\s*\{[^}]*height\s*:\s*auto#s', $html);

            $this->assertTrue($punyaImgFluid || $punyaHeightAuto || $logoNavbar,
                "Gambar ini membawa width dan height tanpa tinggi otomatis, "
                . "sehingga akan terjepit saat CSS membatasi lebarnya:\n" . $tag);

            // Perangkap kedua, kebalikan dari yang di atas.
            //
            // Atribut width membuat lebar gambar PASTI, bukan auto. Aturan CSS
            // yang menjaga rasio saat max-height memotong tinggi hanya berlaku
            // untuk lebar yang auto — jadi dengan atribut width terpasang,
            // tingginya terpotong sementara lebarnya tetap, dan gambarnya melar
            // ke samping. Poster alur pendaftaran sempat melar karenanya.
            if (preg_match('#max-height\s*:#i', $tag)) {
                $this->assertMatchesRegularExpression('#width\s*:\s*auto#i', $tag,
                    "Gambar ini memakai max-height bersama atribut width, tanpa "
                    . "width:auto. Tingginya akan terpotong sementara lebarnya "
                    . "tetap, sehingga gambarnya melar:\n" . $tag);
            }
        }

        $this->assertGreaterThan(0, $diperiksa,
            "Tidak ada gambar berukuran tetap di {$url} — tesnya tidak menguji apa pun di sini");
    }

    /**
     * Halaman publik yang memuat gambar berukuran tetap.
     *
     * Diperiksa lebih dari satu, sebab perangkapnya ada di gambar, bukan di
     * halaman: tes yang hanya membaca beranda akan meloloskan gambar melar di
     * halaman Tentang — dan itu persis yang sempat terjadi.
     *
     * @return array<string, array{0: string}>
     */
    public static function halamanPublik(): array
    {
        return [
            'beranda' => ['/'],
            'tentang' => ['/about'],
            'FAQ' => ['/faq'],
            'minta dihubungi' => ['/minta-dihubungi'],
        ];
    }

    /**
     * Seluruh gambar yang dimuat beranda, dijumlahkan.
     *
     * Inilah angka yang benar-benar dirasakan pengunjung, dan satu-satunya yang
     * tidak bisa disiasati dengan memindahkan beban dari satu berkas ke berkas
     * lain.
     */
    public function test_total_gambar_beranda_wajar(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match_all('#assets/images/([A-Za-z0-9._/-]+\.(?:png|jpg|jpeg|webp|svg))#', $html, $cocok);

        $berkas = array_unique($cocok[1]);
        $this->assertNotEmpty($berkas, 'Tidak ada gambar yang terdeteksi di beranda');

        $total = 0;
        foreach ($berkas as $b) {
            $path = public_path('assets/images/' . $b);
            if (is_file($path)) {
                $total += filesize($path);
            }
        }

        $kb = (int) round($total / 1024);

        $this->assertLessThan(900, $kb,
            "Beranda memuat {$kb} KB gambar. Batasnya 900 KB — di koneksi 4G "
            . 'Indonesia, tiap 500 KB tambahan berarti sekitar satu detik lagi '
            . 'orang menunggu layar kosong.');
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Poster PMB di beranda.
 *
 * Poster adalah gambar: nominal di dalamnya tidak ikut berubah saat
 * config/referral.php diubah. Yang dijaga di sini bukan isi gambarnya —
 * itu mustahil dibaca dari sini — melainkan dua hal yang bisa diperiksa:
 * berkasnya benar-benar ada di tempatnya, dan halaman memang menunjuk ke
 * berkas itu.
 *
 * Gambar yang hilang tidak menimbulkan galat apa pun di server; yang terlihat
 * hanya kotak kosong di beranda, dan itu baru ketahuan kalau ada yang membuka
 * halamannya.
 */
class PosterBerandaTest extends TestCase
{
    private const POSTER = 'assets/images/poster-pmb-genap-2026-2027.jpg';

    public function test_beranda_menampilkan_poster_pmb(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee(asset(self::POSTER), false);
    }

    public function test_berkas_posternya_ada(): void
    {
        $berkas = public_path(self::POSTER);

        $this->assertFileExists($berkas,
            'Poster PMB tidak ada di public/, beranda akan menampilkan gambar rusak');

        $ukuran = @getimagesize($berkas);

        $this->assertNotFalse($ukuran, 'Berkas poster bukan gambar yang bisa dibaca');
        $this->assertSame('image/jpeg', $ukuran['mime']);
    }

    /**
     * Teks alternatifnya menyebutkan isi poster, bukan sekadar "poster".
     *
     * Isi poster tidak terbaca mesin pencari maupun pembaca layar, jadi
     * nominal dan periodenya hanya sampai lewat atribut ini.
     */
    public function test_poster_punya_teks_alternatif_yang_berarti(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match('#<img[^>]*poster-pmb-genap-2026-2027\.jpg[^>]*>#s', $html, $tag);

        $this->assertNotEmpty($tag, 'Tag gambar poster tidak ditemukan');

        preg_match('#alt="([^"]*)"#', $tag[0], $alt);

        $this->assertNotEmpty($alt, 'Poster tidak punya atribut alt');
        $this->assertGreaterThan(40, strlen($alt[1]),
            'Teks alternatif poster terlalu pendek untuk menjelaskan isinya');
    }

    /** Maskot tidak lagi dipakai di bagian itu. */
    public function test_maskot_tidak_lagi_mengisi_bagian_poster(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match('#<section class="ab_one section-padding">.*?</section>#s', $html, $bagian);

        $this->assertNotEmpty($bagian, 'Bagian poster tidak ditemukan');
        $this->assertStringNotContainsString('mascot-unsiro', $bagian[0]);
    }
}

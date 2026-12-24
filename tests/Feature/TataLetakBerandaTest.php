<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Tata letak bagian poster + info pendaftaran di beranda.
 *
 * Yang dijaga di sini adalah hal-hal yang pernah membuat bagian itu terlihat
 * berat sebelah, dan semuanya bisa diperiksa dari HTML + CSS yang dikirim.
 * Kerusakan tata letak tidak menimbulkan galat apa pun di server, jadi
 * satu-satunya yang menyadarinya adalah orang yang kebetulan membuka halaman.
 */
class TataLetakBerandaTest extends TestCase
{
    private function gayaHalaman(): string
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        // Hanya blok gaya milik bagian ini yang diperiksa.
        preg_match('#/\* Bagian "Kuliah Online dari Mana Aja".*?</style>#s', $html, $gaya);

        $this->assertNotEmpty($gaya, 'Blok gaya bagian poster tidak ditemukan');

        return preg_replace('/\s+/u', ' ', $gaya[0]);
    }

    /**
     * Tema memberi `.abmv i` lingkaran 80x80 yang di-float, dimaksudkan untuk
     * ikon besar di samping judul. Aturan itu menyambar juga setiap ikon di
     * dalam daftar rincian, sehingga tanda centang kecil berubah menjadi
     * bulatan abu raksasa yang mendorong teksnya ke mana-mana.
     */
    public function test_ikon_dalam_daftar_tidak_dijadikan_lingkaran(): void
    {
        $gaya = $this->gayaHalaman();

        $this->assertStringContainsString('.ab_one .abmv ul li i', $gaya,
            'Ikon di dalam daftar harus dikembalikan ke ukuran sebaris teks');

        preg_match('#\.ab_one \.abmv ul li i \{([^}]*)\}#', $gaya, $aturan);

        $this->assertNotEmpty($aturan, 'Aturan untuk ikon daftar tidak ditemukan');

        foreach (['float: none', 'width: auto', 'height: auto', 'background: none'] as $wajib) {
            $this->assertStringContainsString($wajib, $aturan[1],
                "Aturan ikon daftar harus memuat \"{$wajib}\"");
        }
    }

    /**
     * Tanpa penyejajaran tegak, poster menempel ke atas sementara kolom kanan
     * jauh lebih tinggi — separuh bawah sisi kiri kosong melompong.
     */
    public function test_kedua_kolom_disejajarkan_di_tengah(): void
    {
        $this->assertStringContainsString('align-items: center', $this->gayaHalaman());
    }

    /**
     * Ukuran poster diatur lewat lebar, bukan tinggi. Membatasi tingginya
     * membuat poster tetap kecil di kolom selebar apa pun, menyisakan ruang
     * kosong di sampingnya.
     */
    public function test_poster_diatur_lewat_lebar_bukan_tinggi(): void
    {
        $gaya = $this->gayaHalaman();

        $this->assertStringContainsString('max-width: 440px', $gaya);

        // Diperiksa pada ATURAN POSTERNYA, bukan pada seluruh blok gaya
        // halaman. Versi pertama tes ini memindai seluruh blok untuk kata
        // "max-height" dan ikut gagal ketika maskot hero — elemen yang sama
        // sekali berbeda, di bagian yang berbeda — justru MEMBUTUHKAN batas
        // tinggi supaya kepalanya tidak terpotong di laptop berlayar pendek.
        // Penjaga yang menyalak pada perubahan yang tidak diawasinya hanya
        // mengajari orang mengabaikannya.
        preg_match('#\.ab_one \.ab_img img \{([^}]*)\}#', $gaya, $aturan);

        $this->assertNotEmpty($aturan, 'Aturan ukuran poster tidak ditemukan');

        $this->assertStringNotContainsString('max-height', $aturan[1],
            'Poster tidak boleh dibatasi tingginya; gunakan lebar');
    }

    /**
     * Gaya inline menang atas segalanya, sehingga penyesuaian untuk layar
     * sempit tidak akan pernah berlaku pada elemen yang memakainya.
     */
    public function test_poster_tidak_memakai_gaya_inline(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match('#<img[^>]*poster-pmb-genap-2026-2027\.jpg[^>]*>#s', $html, $tag);

        $this->assertNotEmpty($tag, 'Tag gambar poster tidak ditemukan');
        $this->assertStringNotContainsString('style=', $tag[0],
            'Ukuran poster diatur di blok gaya, bukan inline');
    }

    /** Ada penyesuaian untuk layar sempit, bukan satu tata letak untuk semua. */
    public function test_ada_penyesuaian_untuk_layar_sempit(): void
    {
        $this->assertStringContainsString('@media (max-width: 991px)', $this->gayaHalaman());
    }
}

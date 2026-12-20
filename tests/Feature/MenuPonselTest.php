<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Submenu pada menu ponsel.
 *
 * Menu "Tentang" punya lima anak — Tentang Kami, dua halaman kode referral,
 * Brosur, dan Kalender Akademik. Di ponsel, menyentuh induknya seharusnya
 * membuka daftar itu, bukan langsung pindah halaman.
 *
 * KENAPA INI DIJAGA TES, PADAHAL CUMA SATU BARIS DI PUSTAKA PIHAK KETIGA
 *
 * Karena tanpa baris itu SELURUH isi submenu tidak bisa dijangkau dari ponsel,
 * dan kegagalannya tidak terlihat seperti kerusakan: menunya tetap bisa
 * disentuh dan halaman tetap terbuka — hanya saja selalu halaman induknya.
 * Tidak ada galat, tidak ada yang kosong. Yang terjadi cuma pengunjung tidak
 * pernah sampai ke halaman yang dicarinya.
 *
 * Pustakanya vendored sejak 2017 dan tidak pernah diperbarui, tetapi kalau
 * suatu saat diganti dengan unduhan baru, tambalan ini ikut hilang tanpa jejak.
 */
class MenuPonselTest extends TestCase
{
    private function pustaka(): string
    {
        $jalur = public_path('assets/js/jquery-simple-mobilemenu.js');

        $this->assertFileExists($jalur, 'Pustaka menu ponsel hilang.');

        return file_get_contents($jalur);
    }

    /**
     * showSlideSubMenu harus menahan navigasi bawaannya.
     *
     * Situs ini memakai menuStyle "slide", jadi fungsi itulah yang dipanggil
     * saat induk menu disentuh. Tanpa preventDefault, kelas "active" memang
     * ditambahkan — lalu peramban tetap mengikuti href-nya dan submenunya
     * hilang bersama halamannya.
     */
    public function test_submenu_geser_menahan_navigasi_bawaan(): void
    {
        $isi = $this->pustaka();

        // Dicari DEFINISI fungsinya, bukan sekadar namanya: nama keduanya juga
        // disebut di dalam komentar tambalan, dan mencari nama saja membuat
        // potongan yang diperiksa berhenti di komentar itu.
        $this->assertSame(
            1,
            preg_match('/showSlideSubMenu\s*=\s*function.*?showAccordionSubMenu\s*=\s*function/s', $isi, $cocok),
            'Kedua definisi fungsi submenu tidak ditemukan'
        );

        $this->assertStringContainsString(
            'e.preventDefault()',
            $cocok[0],
            'Tanpa ini, submenu di ponsel tidak pernah bisa dibuka'
        );
    }

    /** Mode yang dipakai memang "slide", bukan "accordion". */
    public function test_menu_ponsel_memakai_mode_geser(): void
    {
        $this->assertStringContainsString(
            '"menuStyle": "slide"',
            file_get_contents(public_path('assets/js/scripts.js')),
            'Kalau modenya berubah, periksa ulang fungsi mana yang menangani sentuhan induk menu'
        );
    }

    /**
     * Isi submenu Tentang memang ada di halaman.
     *
     * Dijaga supaya tambalan di atas tetap punya alasan: kalau suatu saat
     * submenunya dikosongkan, tes di atas menjaga sesuatu yang tidak lagi
     * dipakai — dan itu justru menyesatkan pembacanya.
     */
    public function test_menu_tentang_punya_submenu_di_tampilan_ponsel(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $anak = (new \DOMXPath($dom))->query(
            '//ul[contains(@class, "mobile_menu")]/li[ul[contains(@class, "sub-menu")]]/ul/li'
        );

        $this->assertGreaterThanOrEqual(
            2,
            $anak->length,
            'Menu ponsel harus punya submenu, kalau tidak tambalan preventDefault tidak ada gunanya'
        );
    }

    /** Kalender akademik bisa dijangkau dari menu ponsel. */
    public function test_kalender_ada_di_menu_ponsel(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $tautan = (new \DOMXPath($dom))->query(
            '//ul[contains(@class, "mobile_menu")]//a[@href="'.route('kalender-akademik').'"]'
        );

        $this->assertSame(1, $tautan->length, 'Kalender Akademik harus ada di menu ponsel');
    }
}

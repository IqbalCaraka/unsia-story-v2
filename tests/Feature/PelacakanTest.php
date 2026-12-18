<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Skrip pelacakan di resources/views/partials/tracking.blade.php.
 *
 * Empat pemasangan sekaligus — Google Tag Manager, GA4, Pixel TikTok, dan Pixel
 * Meta — semuanya berupa potongan kode tertempel yang tidak boleh diubah isinya.
 * Kesalahan di dalamnya tidak menampakkan diri sama sekali di layar: halaman
 * tetap tampil normal, dan satu-satunya tanda hanya muncul di konsol peramban
 * atau sebagai laporan iklan yang diam-diam kosong.
 *
 * Karena itu bentuknya dijaga di sini, bukan diperiksa dengan mata.
 */
class PelacakanTest extends TestCase
{
    /** Halaman mana pun; partial-nya dimuat lewat layout di semua halaman. */
    private function html(string $url = '/'): string
    {
        return $this->get($url)->assertStatus(200)->getContent();
    }

    // ---------- Pixel TikTok ----------

    /**
     * Antrean perintah ditumpuk ke ttq sendiri, bukan ke ttq._i.
     *
     * ttq adalah array, sedangkan ttq._i diisi ttq.load() dengan objek untuk
     * menyimpan antrean per-pixel. Menumpuk ke _i berarti memanggil .push pada
     * objek, dan itu melempar TypeError sebelum satu pun event sempat mengantre.
     *
     * Bentuk rusak itu pernah benar-benar terpasang sejak commit pertama, jadi
     * yang dijaga bukan hanya bentuk yang benar melainkan juga ketiadaan bentuk
     * yang salah: keduanya sama-sama diperiksa supaya penggantian yang keliru
     * tidak bisa lolos dengan menambahkan baris baru di sebelahnya.
     */
    public function test_antrean_tiktok_memakai_bentuk_resmi(): void
    {
        $html = $this->html();

        $this->assertStringContainsString(
            't.push([e].concat(Array.prototype.slice.call(arguments,0)))',
            $html,
            'Antrean Pixel TikTok harus memakai bentuk resmi dari TikTok Events Manager'
        );

        $this->assertStringNotContainsString(
            't._i.push([e,arguments])',
            $html,
            'Bentuk ini melempar "t._i.push is not a function" di setiap halaman'
        );
    }

    /**
     * ttq.page() harus tetap dipanggil.
     *
     * Tanpa panggilan ini events.js tetap termuat dan TikTok tetap melaporkan
     * pixelnya terpasang, tetapi kunjungan halaman tidak pernah dikirim — persis
     * keadaan yang pernah terjadi, hanya dengan sebab berbeda.
     */
    public function test_tiktok_mengirim_kunjungan_halaman(): void
    {
        $this->assertStringContainsString('ttq.page()', $this->html());
    }

    public function test_tiktok_dimuat_dengan_id_pixelnya(): void
    {
        $this->assertStringContainsString("ttq.load('D8PUC6BC77UCDHMP6ANG')", $this->html());
    }

    // ---------- Pixel Meta ----------

    public function test_meta_dimuat_dan_mengirim_kunjungan_halaman(): void
    {
        $html = $this->html();

        $this->assertStringContainsString("fbq('init', '1983936778871947')", $html);
        $this->assertStringContainsString("fbq('track', 'PageView')", $html);
    }

    // ---------- Google ----------

    public function test_ga4_dan_google_ads_dimuat(): void
    {
        $html = $this->html();

        $this->assertStringContainsString("gtag('config', 'G-PSTRQ3WEZ6')", $html);
        $this->assertStringContainsString("gtag('config', 'AW-18143113249')", $html);
    }

    public function test_google_tag_manager_dimuat(): void
    {
        $this->assertStringContainsString('GTM-PCN9L82G', $this->html());
    }

    /**
     * Pelacakannya ikut di halaman lain, bukan hanya beranda.
     *
     * Partial-nya dipanggil dari layout, jadi seharusnya memang begitu — tetapi
     * halaman yang memakai layout sendiri pernah ada, dan kehilangan pelacakan
     * di satu halaman tidak terlihat sampai laporannya dibandingkan.
     */
    public function test_pelacakan_ikut_di_halaman_penting(): void
    {
        foreach (['/minta-dihubungi', '/tentang-kode-referral'] as $url) {
            $html = $this->html($url);

            $this->assertStringContainsString('ttq.page()', $html, "Pixel TikTok hilang di {$url}");
            $this->assertStringContainsString("fbq('track', 'PageView')", $html, "Pixel Meta hilang di {$url}");
            $this->assertStringContainsString('G-PSTRQ3WEZ6', $html, "GA4 hilang di {$url}");
        }
    }
}

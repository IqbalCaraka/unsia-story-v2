<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman program Bantuan Pendidikan — UNSIA Story Support.
 *
 * Isinya dibaca dari config/bantuan.php, yang disalin apa adanya dari berkas
 * FAQ final milik pemilik situs. Yang dijaga di sini terutama dua hal:
 *
 * 1. Seluruh 50 tanya-jawab benar-benar tampil, tidak ada yang tercecer saat
 *    dikelompokkan untuk tampilan.
 * 2. Besaran bantuan dan jumlah penerima TIDAK bocor. Keduanya sengaja tidak
 *    diumumkan sampai periodenya dibuka, dan halaman ini halaman publik.
 */
class BantuanPendidikanHalamanTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/bantuan-pendidikan';

    public function test_halaman_bisa_dibuka(): void
    {
        $this->get(self::URL)->assertStatus(200);
    }

    public function test_seluruh_faq_tampil(): void
    {
        $html = $this->get(self::URL)->assertStatus(200)->getContent();

        $faq = config('bantuan.faq');
        $this->assertCount(50, $faq, 'Jumlah FAQ di config berubah dari 50');

        $hilang = [];
        foreach ($faq as $item) {
            if (! str_contains($html, e($item['tanya']))) {
                $hilang[] = $item['no'].'. '.$item['tanya'];
            }
        }

        $this->assertSame([], $hilang,
            "Ada pertanyaan yang tidak tampil di halaman:\n".implode("\n", $hilang));
    }

    /**
     * Jawabannya ikut tampil, bukan cuma pertanyaannya.
     *
     * Memakai <details>, isinya tetap ada di HTML walau sedang tertutup —
     * itu disengaja, supaya mesin pencari tetap membacanya.
     */
    public function test_jawaban_ikut_termuat(): void
    {
        $html = $this->get(self::URL)->assertStatus(200)->getContent();

        foreach (config('bantuan.faq') as $item) {
            $this->assertStringContainsString(e($item['jawab']), $html,
                "Jawaban nomor {$item['no']} tidak termuat");
        }
    }

    public function test_mekanisme_enam_tahap_tampil(): void
    {
        $html = $this->get(self::URL)->assertStatus(200)->getContent();

        $tahapan = config('bantuan.tahapan');
        $this->assertCount(6, $tahapan);

        foreach ($tahapan as $tahap) {
            $this->assertStringContainsString(e($tahap['judul']), $html);
        }
    }

    public function test_syarat_nilai_dan_kode_tampil(): void
    {
        $this->get(self::URL)
            ->assertStatus(200)
            ->assertSee(config('bantuan.ips_minimal'))
            ->assertSee('unsia.my.id')
            ->assertSee('unsia.tubel');
    }

    /**
     * Besaran bantuan dan jumlah penerima tidak boleh muncul.
     *
     * FAQ nomor 3 dan 28 menyatakan sendiri bahwa keduanya baru diumumkan
     * saat periode dibuka. Halaman ini tidak boleh mendahuluinya.
     */
    public function test_besaran_dan_jumlah_penerima_tidak_bocor(): void
    {
        $html = $this->get(self::URL)->assertStatus(200)->getContent();

        foreach (['Rp500.000', 'Rp 500.000', 'Rp1.000.000', 'kuota'] as $terlarang) {
            $this->assertStringNotContainsStringIgnoringCase($terlarang, $html,
                "Halaman menyebut \"{$terlarang}\" — itu sengaja belum diumumkan.");
        }
    }

    /**
     * Tertaut dari navbar, di menu desktop MAUPUN seluler.
     *
     * Dihitung kemunculannya: navbar menyimpan dua daftar terpisah, dan
     * asersi yang berhenti pada kecocokan pertama tetap hijau walau salah
     * satu daftarnya kehilangan menu itu.
     */
    public function test_tertaut_dari_navbar_desktop_dan_seluler(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $this->assertGreaterThanOrEqual(2, substr_count($html, route('bantuan-pendidikan')),
            'Menu Bantuan Pendidikan harus ada di menu desktop dan seluler');

        $this->assertStringContainsString('Bantuan Pendidikan', $html);
    }

    public function test_terdaftar_di_sitemap(): void
    {
        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('/bantuan-pendidikan', false);
    }

    public function test_menegaskan_bukan_program_kampus(): void
    {
        $this->get(self::URL)
            ->assertStatus(200)
            ->assertSee('tidak membiayai', false);
    }

    public function test_tidak_mengaku_berkedudukan_resmi(): void
    {
        $html = $this->get(self::URL)->assertStatus(200)->getContent();

        foreach (['mitra pemasaran resmi', 'platform digital resmi'] as $klaim) {
            $this->assertStringNotContainsStringIgnoringCase($klaim, $html);
        }
    }
}

<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Situs ini tidak mengaku berkedudukan resmi.
 *
 * Klaim semacam "mitra pemasaran resmi" menjanjikan kedudukan yang lebih dari
 * yang sebenarnya dipegang. Ia sempat tersebar di tiga belas tempat —
 * disclaimer, lencana beranda, meta description, baris hak cipta, bahkan email
 * yang dikirim ke mahasiswa.
 *
 * Yang dijaga di sini: klaim itu tidak kembali masuk diam-diam, misalnya saat
 * seseorang menyalin satu baris dari riwayat atau dari halaman lain.
 *
 * Penyebutan "resmi" yang menunjuk milik KAMPUS tetap boleh — "situs resmi
 * universitas", "portal resmi pmb.unsia.ac.id". Itu justru yang menjaga
 * pembaca tidak salah mengira situs ini milik kampus.
 */
class KlaimKedudukanTest extends TestCase
{
    public static function halamanPublik(): array
    {
        return [
            'beranda' => ['/'],
            'tentang' => ['/about'],
            'FAQ' => ['/faq'],
            'kode referral' => ['/tentang-kode-referral'],
            'kebijakan privasi' => ['/kebijakan-privasi'],
            'minta dihubungi' => ['/minta-dihubungi'],
            'prodi akuntansi' => ['/prodi/akuntansi'],
        ];
    }

    #[DataProvider('halamanPublik')]
    public function test_tidak_mengaku_berkedudukan_resmi(string $url): void
    {
        $html = $this->get($url)->assertStatus(200)->getContent();

        $teks = preg_replace('/\s+/u', ' ', $html);

        foreach ([
            'mitra pemasaran resmi',
            'Mitra Pemasaran Resmi',
            'Official Marketing Representative',
            'platform digital resmi',
        ] as $klaim) {
            $this->assertStringNotContainsString($klaim, $teks,
                "Halaman {$url} mengaku \"{$klaim}\" — klaim kedudukan resmi sudah dilepas "
                . 'dari seluruh situs, dan menyisakannya di satu tempat membuat sisanya sia-sia');
        }
    }

    /**
     * Yang tetap harus ada: penegasan bahwa situs ini BUKAN milik kampus.
     *
     * Melepas klaim "resmi" tanpa menegaskan ini justru memperburuk keadaan —
     * pembaca dibiarkan menebak sendiri hubungannya dengan universitas.
     */
    public function test_tetap_menegaskan_bukan_situs_kampus(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();
        $teks = preg_replace('/\s+/u', ' ', $html);

        $this->assertStringContainsString('bukan', $teks);
        $this->assertStringContainsString('unsia.ac.id', $teks,
            'Situs resmi universitas harus tetap ditunjukkan');
        $this->assertStringContainsString('pmb.unsia.ac.id', $teks,
            'Portal pendaftaran resmi harus tetap ditunjukkan');
    }

    /**
     * Peran yang sebenarnya tetap disebut. Membuang kata "resmi" bukan berarti
     * menyembunyikan hubungan dengan kampus — hanya tidak melebih-lebihkannya.
     */
    public function test_peran_sebagai_mitra_pemasaran_tetap_disebut(): void
    {
        $teks = preg_replace('/\s+/u', ' ',
            $this->get('/')->assertStatus(200)->getContent());

        $this->assertStringContainsString('Mitra Pemasaran', $teks);
    }

    /**
     * Penyebutan "resmi" untuk milik kampus tidak boleh ikut terbuang.
     *
     * Pembersihan yang terlalu rajin akan menghapusnya juga, dan justru
     * kalimat-kalimat itulah yang menjaga pembaca tahu mana yang milik kampus.
     */
    public function test_penyebutan_resmi_milik_kampus_tetap_ada(): void
    {
        $teks = preg_replace('/\s+/u', ' ',
            $this->get('/')->assertStatus(200)->getContent());

        $this->assertStringContainsString('Situs resmi universitas', $teks);
    }
}

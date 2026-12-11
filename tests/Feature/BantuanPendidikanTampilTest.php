<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Bantuan Pendidikan — UNSIA Story Support muncul sebagai manfaat NOMOR SATU.
 *
 * Urutannya bukan selera: ini manfaat yang paling membedakan kode referral
 * kami dari sekadar potongan harga, dan pemiliknya meminta ia berada di
 * puncak daftar. Daftar manfaat gampang bertambah seiring waktu, dan tanpa
 * penjaga, yang baru cenderung ditempel di bawah sampai yang ini tenggelam.
 *
 * Yang TIDAK boleh ikut tersebut: besaran bantuannya dan jumlah penerimanya.
 * Keduanya sengaja tidak diumumkan — yang dijanjikan hanya kesempatan
 * mengikuti seleksinya.
 */
class BantuanPendidikanTampilTest extends TestCase
{
    use RefreshDatabase;

    /** Halaman yang wajib memuat manfaat ini. */
    public static function halaman(): array
    {
        return [
            'beranda' => ['/'],
            'tentang kode referral' => ['/tentang-kode-referral'],
            'kode referral tubel' => ['/kode-referral-unsia-tubel'],
        ];
    }

    #[DataProvider('halaman')]
    public function test_manfaat_bantuan_pendidikan_disebut(string $url): void
    {
        $this->get($url)
            ->assertStatus(200)
            ->assertSee('Bantuan Pendidikan', false);
    }

    #[DataProvider('halaman')]
    public function test_besaran_dan_kuota_tidak_disebut(string $url): void
    {
        $html = $this->get($url)->assertStatus(200)->getContent();

        // Angka-angka ini milik program bantuan, bukan milik kode referral.
        // Rp500.000 dan Rp100.000 memang boleh muncul — itu potongan UKT dan
        // cashback, yang perkaranya berbeda.
        foreach (['kuota', 'jumlah penerima'] as $terlarang) {
            $this->assertStringNotContainsStringIgnoringCase(
                $terlarang,
                $html,
                "Halaman {$url} menyebut \"{$terlarang}\" — itu sengaja tidak diumumkan."
            );
        }
    }

    /**
     * Diperiksa pada POSISINYA, bukan sekadar keberadaannya.
     *
     * Kalau hanya diperiksa "ada atau tidak", manfaat ini bisa saja digeser ke
     * paling bawah dan tesnya tetap hijau — padahal justru urutannya yang
     * diminta.
     */
    public function test_jadi_manfaat_pertama_di_halaman_kode_referral(): void
    {
        $html = $this->get('/tentang-kode-referral')->assertStatus(200)->getContent();

        $bantuan = strpos($html, 'Bantuan Pendidikan');
        $potongan = strpos($html, 'Potongan UKT Rp500.000');

        $this->assertNotFalse($bantuan, 'Manfaat Bantuan Pendidikan tidak ada');
        $this->assertNotFalse($potongan, 'Kartu Potongan UKT tidak ada');
        $this->assertLessThan(
            $potongan,
            $bantuan,
            'Bantuan Pendidikan harus berada di atas kartu Potongan UKT'
        );
    }

    public function test_jadi_manfaat_pertama_di_beranda(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $bantuan = strpos($html, 'Bantuan Pendidikan');
        $grup = strpos($html, 'Pendampingan grup di awal kuliah');

        $this->assertNotFalse($bantuan, 'Manfaat Bantuan Pendidikan tidak ada di beranda');
        $this->assertNotFalse($grup, 'Butir pendampingan grup tidak ada di beranda');
        $this->assertLessThan(
            $grup,
            $bantuan,
            'Di daftar benefit beranda, Bantuan Pendidikan harus berada paling atas'
        );
    }

    public function test_judul_bagian_menyebut_lima_keuntungan(): void
    {
        // Jumlah kartunya lima; judul yang masih menulis "Empat" berarti ada
        // kartu yang ditambah tanpa judulnya ikut diperbarui.
        $this->get('/tentang-kode-referral')
            ->assertStatus(200)
            ->assertSee('Lima Keuntungan')
            ->assertDontSee('Empat Keuntungan');
    }
}

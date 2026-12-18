<?php

namespace Tests\Feature;

use App\Models\Downline;
use App\Models\Prodi;
use App\Models\SkemaDownline;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Penyaring isian hanya-angka: resources/views/partials/penyaring-angka.blade.php.
 *
 * Isian nomor menolak huruf sejak diketik, bukan baru setelah dikirim. Aturan
 * sebenarnya tetap di server - penyaring di peramban selalu bisa dilewati - tapi
 * penolakan dari server baru terbaca di layar berikutnya, dan sampai saat itu
 * orang yang salah ketik tidak tahu apa-apa.
 *
 * Skripnya pernah ditulis terpisah di beberapa halaman dengan perhitungan
 * kursor yang berbeda-beda, dan salah satunya keliru. Karena itu yang dijaga di
 * sini bukan hanya keberadaannya, melainkan juga ketunggalannya.
 */
class PenyaringAngkaTest extends TestCase
{
    use RefreshDatabase;

    private function downline(): User
    {
        $skema = SkemaDownline::create([
            'nama' => 'Reguler',
            'uang_pendapatan' => 50000,
            'aktif' => true,
        ]);

        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        Downline::buatUntuk($user, 'aktif', $skema->id);

        return $user;
    }

    /**
     * Mahasiswa yang formulir cashback-nya benar-benar tampil.
     *
     * Peran saja tidak cukup: tanpa prodi dan tahun ajar, halamannya tampil
     * tanpa formulir sama sekali - dan tes yang memeriksa isiannya akan gagal
     * karena alasan yang tidak ada hubungannya dengan penyaring ini.
     */
    private function mahasiswa(): User
    {
        $periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027',
            'ganjil_genap' => 'ganjil',
            'nominal_cashback' => 100000,
        ]);

        return User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => 'Budi',
            'nim' => '2200000001',
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $periode->id,
        ]);
    }

    private function isian(string $html, string $nama): \DOMNodeList
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        return (new \DOMXPath($dom))->query('//input[@name="'.$nama.'"]');
    }

    // ---------- Penyaringnya sampai ke kedua layout ----------

    public function test_penyaring_ikut_di_halaman_publik(): void
    {
        $this->assertStringContainsString(
            '[data-hanya-angka]',
            $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent(),
            'Penyaring harus ikut lewat layouts/app.blade.php'
        );
    }

    public function test_penyaring_ikut_di_halaman_panel(): void
    {
        $this->assertStringContainsString(
            '[data-hanya-angka]',
            $this->actingAs($this->downline())
                ->get(route('downline.calon.index'))->assertStatus(200)->getContent(),
            'Penyaring harus ikut lewat layouts/admin.blade.php'
        );
    }

    /**
     * Penyaringnya tidak boleh ikut tergantikan oleh @section('scripts').
     *
     * Halaman yang mengisi bagian itu menggantikan seluruh isinya, jadi
     * include-nya diletakkan di luar. Halaman Minta Dihubungi tidak memakai
     * bagian itu, sedangkan halaman cashback memakainya - keduanya diperiksa.
     */
    public function test_penyaring_tidak_hilang_di_halaman_yang_punya_skrip_sendiri(): void
    {
        $this->assertStringContainsString(
            '[data-hanya-angka]',
            $this->actingAs($this->mahasiswa())->get(route('cashback.index'))->assertStatus(200)->getContent()
        );
    }

    // ---------- Hanya ada satu salinan, dan hitungannya yang benar ----------

    /**
     * Letak kursor dihitung dari banyaknya angka di sebelah kirinya.
     *
     * Cara lama - selisih panjang sebelum dan sesudah - keliru begitu ada
     * karakter terbuang di sebelah KANAN kursor: pada "0812abc3456" dengan
     * kursor di 4 ia menghasilkan 1, dan pada kursor di 0 ia menghasilkan -1.
     */
    public function test_penyaring_memakai_perhitungan_kursor_yang_benar(): void
    {
        $html = $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent();

        $this->assertStringContainsString('slice(0, kursor)', $html);
        $this->assertStringNotContainsString('sebelum.length - sesudah.length', $html);
    }

    /** Satu halaman tidak boleh memuat dua penyaring sekaligus. */
    public function test_penyaring_hanya_ada_satu_salinan_per_halaman(): void
    {
        foreach ([
            'minta-dihubungi' => $this->get(route('minta-dihubungi'))->getContent(),
            'cashback' => $this->actingAs($this->mahasiswa())->get(route('cashback.index'))->getContent(),
        ] as $nama => $html) {
            $this->assertSame(
                1,
                substr_count($html, "querySelectorAll('[data-hanya-angka]')"),
                "Halaman {$nama} memuat penyaring lebih dari sekali"
            );
        }
    }

    // ---------- Isian yang ditandai ----------

    public function test_isian_nomor_hp_minta_dihubungi_ditandai(): void
    {
        $isian = $this->isian(
            $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent(),
            'telepon'
        );

        $this->assertSame(1, $isian->length);
        $this->assertTrue($isian->item(0)->hasAttribute('data-hanya-angka'));
        $this->assertSame('tel', $isian->item(0)->getAttribute('type'));
    }

    /**
     * Formulir calon mahasiswa punya DUA isian nomor - satu untuk menambah, satu
     * di dalam tiap baris untuk mengubah. Keduanya pernah bertipe text tanpa
     * penyaring sama sekali.
     */
    public function test_isian_nomor_hp_calon_mahasiswa_ditandai(): void
    {
        $isian = $this->isian(
            $this->actingAs($this->downline())
                ->get(route('downline.calon.index'))->assertStatus(200)->getContent(),
            'no_hp'
        );

        $this->assertGreaterThanOrEqual(1, $isian->length);

        foreach ($isian as $satu) {
            $this->assertTrue(
                $satu->hasAttribute('data-hanya-angka'),
                'Setiap isian nomor HP harus ditandai, termasuk yang di formulir ubah'
            );
            $this->assertSame('tel', $satu->getAttribute('type'));
        }
    }

    public function test_isian_nomor_cashback_ditandai(): void
    {
        $isian = $this->isian(
            $this->actingAs($this->mahasiswa())->get(route('cashback.index'))->assertStatus(200)->getContent(),
            'nomor'
        );

        $this->assertSame(1, $isian->length);
        $this->assertTrue($isian->item(0)->hasAttribute('data-hanya-angka'));
    }
}

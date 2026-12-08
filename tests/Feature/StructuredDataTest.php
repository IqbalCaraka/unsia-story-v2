<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Structured data yang dikirim ke mesin pencari.
 *
 * Penanda yang rusak lebih merugikan daripada tidak ada penanda sama sekali:
 * Google mengabaikannya diam-diam, dan tidak ada apa pun di situs yang
 * menunjukkan ada yang salah. Satu koma kurang di JSON sudah cukup.
 */
class StructuredDataTest extends TestCase
{
    /** @return list<array{0: string}> dari satu halaman */
    private function blokJsonLd(string $url): array
    {
        $html = $this->get($url)->assertStatus(200)->getContent();

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $cocok);

        $hasil = [];

        foreach ($cocok[1] as $mentah) {
            $data = json_decode(trim($mentah), true);

            $this->assertNotNull($data,
                "JSON-LD di {$url} tidak bisa diurai: " . json_last_error_msg()
                . "\n" . substr(trim($mentah), 0, 300));

            $hasil[] = $data;
        }

        return $hasil;
    }

    private function cari(array $blok, string $tipe): ?array
    {
        foreach ($blok as $b) {
            if (($b['@type'] ?? null) === $tipe) {
                return $b;
            }
        }

        return null;
    }

    public static function halamanBerpenanda(): array
    {
        return [
            'beranda' => ['/'],
            'FAQ' => ['/faq'],
            'tentang' => ['/about'],
            'prodi akuntansi' => ['/prodi/akuntansi'],
            'kebijakan privasi' => ['/kebijakan-privasi'],
            'minta dihubungi' => ['/minta-dihubungi'],
        ];
    }

    /** Semua JSON-LD di situs harus bisa diurai. */
    #[DataProvider('halamanBerpenanda')]
    public function test_seluruh_json_ld_sah(string $url): void
    {
        $blok = $this->blokJsonLd($url);

        $this->assertNotEmpty($blok, "Tidak ada JSON-LD sama sekali di {$url}");
    }

    public static function halamanProdi(): array
    {
        return [
            'akuntansi' => ['/prodi/akuntansi', 'S1 Akuntansi', 'Sarjana Akuntansi (S.Ak)'],
            'informatika' => ['/prodi/informatika', 'S1 Informatika', 'Sarjana Komputer (S.Kom)'],
            'komunikasi' => ['/prodi/komunikasi', 'S1 Komunikasi', 'Sarjana Ilmu Komunikasi (S.I.Kom)'],
            'manajemen' => ['/prodi/manajemen', 'S1 Manajemen', 'Sarjana Manajemen (S.M)'],
            'sistem informasi' => ['/prodi/sistem-informasi', 'S1 Sistem Informasi', 'Sarjana Komputer (S.Kom)'],
            'teknologi informasi' => ['/prodi/teknologi-informasi', 'S1 Teknologi Informasi', 'Sarjana Komputer (S.Kom)'],
        ];
    }

    #[DataProvider('halamanProdi')]
    public function test_halaman_prodi_menyatakan_diri_sebagai_course(string $url, string $nama, string $gelar): void
    {
        $course = $this->cari($this->blokJsonLd($url), 'Course');

        $this->assertNotNull($course, "Halaman {$url} tidak punya penanda Course");

        $this->assertSame($nama, $course['name']);
        $this->assertSame($gelar, $course['educationalCredentialAwarded']);
        $this->assertNotEmpty($course['description']);
        $this->assertSame(url($url), $course['url']);
    }

    /**
     * Penyelenggaranya UNIVERSITAS, bukan UNSIA Story.
     *
     * Kami mitra pemasaran; menulis diri sendiri sebagai penyelenggara program
     * akademik adalah klaim yang tidak berhak kami buat.
     */
    /**
     * Argumen $nama dan $gelar ikut diterima walau tidak dipakai di sini.
     * Penyedia datanya sama dengan tes di atas — dan PHPUnit memberi peringatan
     * untuk data set yang argumennya lebih banyak daripada yang diterima
     * metodenya, yang membuat seluruh rangkaian tes keluar dengan kode galat.
     */
    #[DataProvider('halamanProdi')]
    public function test_penyelenggara_adalah_universitas(string $url, string $nama, string $gelar): void
    {
        $course = $this->cari($this->blokJsonLd($url), 'Course');

        $this->assertSame('CollegeOrUniversity', $course['provider']['@type']);
        $this->assertSame('Universitas Siber Asia', $course['provider']['name']);
        $this->assertStringNotContainsString('UNSIA Story', $course['provider']['name']);
    }

    /**
     * Harga di hasil pencarian harus sama dengan harga di halaman.
     *
     * Angka yang berbeda membuat orang merasa ditipu sebelum sempat masuk,
     * jadi keduanya dibaca dari config yang sama.
     */
    public function test_harga_di_penanda_mengikuti_config(): void
    {
        $course = $this->cari($this->blokJsonLd('/prodi/akuntansi'), 'Course');

        $this->assertSame(\App\Support\Referral::ukt(), $course['offers']['price']);
        $this->assertSame('IDR', $course['offers']['priceCurrency']);
    }

    // ---------- Remah roti ----------

    public static function halamanBerremah(): array
    {
        return [
            'tentang' => ['/about', ['Beranda', 'Tentang']],
            'FAQ' => ['/faq', ['Beranda', 'FAQ']],
            'prodi' => ['/prodi/akuntansi', ['Beranda', 'Program Studi', 'Akuntansi']],
            'kebijakan privasi' => ['/kebijakan-privasi', ['Beranda', 'Kebijakan Privasi']],
        ];
    }

    #[DataProvider('halamanBerremah')]
    public function test_remah_roti_dinyatakan_untuk_mesin_pencari(string $url, array $harapan): void
    {
        $remah = $this->cari($this->blokJsonLd($url), 'BreadcrumbList');

        $this->assertNotNull($remah, "Halaman {$url} tidak punya BreadcrumbList");

        $nama = array_column($remah['itemListElement'], 'name');

        $this->assertSame($harapan, $nama,
            'Remah roti untuk mesin pencari harus sama dengan yang tampil di layar');

        // Urutannya harus 1, 2, 3 ... Google mengabaikan rantai yang nomornya
        // kacau, tanpa memberi tahu apa pun.
        $this->assertSame(
            range(1, count($remah['itemListElement'])),
            array_column($remah['itemListElement'], 'position')
        );
    }

    /**
     * Butir terakhir tidak boleh menautkan ke halaman itu sendiri — itu yang
     * membuat Google mengabaikan seluruh rantainya.
     */
    public function test_butir_terakhir_remah_roti_tidak_bertaut(): void
    {
        $remah = $this->cari($this->blokJsonLd('/prodi/akuntansi'), 'BreadcrumbList');

        $terakhir = end($remah['itemListElement']);

        $this->assertArrayNotHasKey('item', $terakhir,
            'Butir terakhir remah roti adalah halaman yang sedang dibuka, jadi tidak ditautkan');

        $this->assertArrayHasKey('item', $remah['itemListElement'][0],
            'Butir pertama (Beranda) harus menautkan ke beranda');
    }

    /** Penanda yang sudah ada sebelumnya tidak boleh hilang. */
    public function test_penanda_situs_tetap_ada(): void
    {
        $beranda = $this->blokJsonLd('/');

        $this->assertNotNull($this->cari($beranda, 'EducationalOrganization'));
        $this->assertNotNull($this->cari($beranda, 'WebSite'));

        $this->assertNotNull($this->cari($this->blokJsonLd('/faq'), 'FAQPage'));
    }
}

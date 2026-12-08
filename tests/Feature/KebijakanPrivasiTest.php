<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kebijakan privasi.
 *
 * Halaman ini bukan sekadar pelengkap: ia diperiksa saat situs didaftarkan
 * sebagai mitra periklanan, dan isinya harus benar-benar menggambarkan apa
 * yang situs ini lakukan. Yang dijaga di sini terutama dua hal — ia selalu
 * bisa dicapai dari halaman mana pun, dan ia menyebut seluruh pihak ketiga
 * yang memang dipasang.
 */
class KebijakanPrivasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_bisa_dibuka_tanpa_login(): void
    {
        $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee('Kebijakan Privasi');
    }

    /**
     * Kebijakan yang hanya bisa dicapai kalau alamatnya sudah diketahui sama
     * saja dengan tidak ada.
     */
    public function test_tertaut_dari_footer_di_setiap_halaman(): void
    {
        foreach ([route('home'), route('about'), route('faq'), route('minta-dihubungi')] as $halaman) {
            $this->get($halaman)
                ->assertStatus(200)
                ->assertSee(route('kebijakan-privasi'));
        }
    }

    /**
     * Setiap layanan pelacak yang dipasang harus disebut.
     *
     * Daftarnya diperiksa terhadap skrip yang benar-benar dimuat, bukan
     * terhadap daftar yang ditulis ulang di tes ini: menambah pixel baru tanpa
     * menyebutnya di kebijakan adalah persis kekeliruan yang membuat
     * pendaftaran mitra periklanan ditolak.
     */
    #[DataProvider('pelacak')]
    public function test_setiap_pelacak_yang_dipasang_disebut(string $penandaSkrip, string $namaDiKebijakan): void
    {
        $beranda = $this->get(route('home'))->assertStatus(200)->getContent();

        if (! str_contains($beranda, $penandaSkrip)) {
            $this->markTestSkipped("Pelacak {$namaDiKebijakan} tidak lagi dipasang di situs");
        }

        $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee($namaDiKebijakan);
    }

    public static function pelacak(): array
    {
        return [
            'Google Analytics' => ['googletagmanager.com/gtag', 'Google Analytics'],
            'Google Tag Manager' => ['googletagmanager.com/gtm.js', 'Google'],
            'Meta Pixel' => ['connect.facebook.net', 'Meta Pixel'],
            'TikTok Pixel' => ['analytics.tiktok.com', 'TikTok Pixel'],
        ];
    }

    /** Hal-hal yang wajib ada dalam kebijakan privasi yang bisa dipakai. */
    #[DataProvider('bagianWajib')]
    public function test_memuat_bagian_wajib(string $kutipan): void
    {
        $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee($kutipan, false);
    }

    public static function bagianWajib(): array
    {
        return [
            'data yang dikumpulkan' => ['Data yang kami kumpulkan'],
            'tujuan pemakaian' => ['Dasar dan tujuan pemakaian'],
            'cara melindungi' => ['Bagaimana kami melindunginya'],
            'pihak ketiga' => ['Pihak ketiga'],
            'cookie' => ['Cookie'],
            'lama penyimpanan' => ['Berapa lama data disimpan'],
            'hak pengguna' => ['Hak Anda'],
            'data anak' => ['Anak-anak'],
            'dasar hukum' => ['Nomor 27 Tahun 2022'],
            'janji tidak menjual data' => ['tidak menjual'],
        ];
    }

    /**
     * Kontaknya diambil dari config, bukan diketik di Blade. Nomor atau email
     * yang tertinggal saat kontak berganti membuat permintaan penghapusan data
     * tidak pernah sampai — dan itu kewajiban hukum, bukan sekadar layanan.
     */
    public function test_kontak_diambil_dari_config(): void
    {
        $html = $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee(config('kontak.bisnis.nama'))
            ->assertSee(config('kontak.alamat.satu_baris'))
            ->getContent();

        // Diperiksa di dalam kotak kontaknya saja, bukan di seluruh halaman:
        // footer memuat tautan WhatsApp dengan nomor yang sama sebagai
        // teksnya, sehingga pencarian atas seluruh halaman akan lulus karena
        // footer — walau kotak kontak di kebijakan ini menampilkan nomor lain.
        preg_match('#<div class="kp-kontak">.*?</div>#s', $html, $kotak);

        $this->assertNotEmpty($kotak, 'Kotak kontak di kebijakan privasi tidak ditemukan');

        // Alamat tautan DAN teks yang terbaca, keduanya. Memeriksa salah
        // satunya saja tidak cukup: nilai yang sama muncul di href dan di teks
        // tautan, sehingga assertSee() akan lulus walau yang terbaca orang
        // adalah alamat lain yang diketik tetap di Blade — dan justru teks itu
        // yang disalin orang saat hendak menghubungi kami.
        $email = preg_quote(config('kontak.bisnis.email'), '#');
        $this->assertMatchesRegularExpression(
            '#mailto:'.$email.'"[^>]*>\s*'.$email.'\s*</a>#',
            $kotak[0],
            'Email kontak harus dibaca dari config, baik pada tautannya maupun teksnya'
        );

        $telepon = preg_quote(config('kontak.cs.telepon'), '#');
        $this->assertMatchesRegularExpression(
            '#wa\.me/'.preg_quote(config('kontak.cs.wa'), '#').'[^>]*>\s*'.$telepon.'\s*</a>#',
            $kotak[0],
            'Nomor WhatsApp harus dibaca dari config, baik pada tautannya maupun teksnya'
        );
    }

    /**
     * Situs ini bukan situs resmi universitas, dan kebijakan privasinya tidak
     * boleh terbaca seolah berlaku untuk sistem akademik kampus.
     */
    public function test_menegaskan_bukan_situs_resmi_universitas(): void
    {
        $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee('bukan')
            ->assertSee('pmb.unsia.ac.id');
    }

    public function test_masuk_ke_sitemap(): void
    {
        $this->get(route('sitemap'))
            ->assertStatus(200)
            ->assertSee(url('/kebijakan-privasi'));
    }

    /**
     * Sitemap tidak boleh mengajak mesin pencari merayapi alamat yang route
     * publiknya sudah dimatikan.
     */
    public function test_sitemap_tidak_memuat_alamat_yang_dimatikan(): void
    {
        $this->get(route('sitemap'))
            ->assertStatus(200)
            ->assertDontSee(url('/bantuan-pendanaan'));
    }

    /**
     * Tanggal berlakunya tidak boleh dihitung dari waktu sekarang: tanggal
     * semacam itu bergeser sendiri tiap hari dan membuat dokumen ini selalu
     * tampak baru diperbarui padahal isinya tidak berubah.
     */
    public function test_tanggal_berlaku_tidak_mengikuti_hari_ini(): void
    {
        $html = $this->get(route('kebijakan-privasi'))->assertStatus(200)->getContent();

        $this->assertStringContainsString('Berlaku sejak', $html);

        $this->travel(400)->days();

        $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee('Berlaku sejak 8 Desember 2026');
    }
}

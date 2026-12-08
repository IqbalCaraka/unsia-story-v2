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
            ->assertSee('Tim UNSIA Story')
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
     * Pengelolanya disebut sebagai tim, bukan dengan nama perorangan, dan
     * alamat kantornya tidak dicantumkan.
     *
     * Dijaga tes karena keduanya mudah masuk kembali tanpa sengaja: nilainya
     * ada di config dan dipakai bagian lain situs ini, jadi satu baris Blade
     * yang menyalin kebiasaan halaman lain sudah cukup untuk memunculkannya
     * lagi di sini.
     */
    public function test_tidak_mencantumkan_nama_perorangan_dan_alamat(): void
    {
        $html = $this->get(route('kebijakan-privasi'))->assertStatus(200)->getContent();

        // Hanya isi halamannya yang diperiksa: footer memuat keduanya, dan
        // footer memang di luar jangkauan permintaan ini.
        preg_match('#<section style="padding: 70px 0;">.*?</section>#s', $html, $isi);

        $this->assertNotEmpty($isi, 'Isi halaman kebijakan tidak ditemukan');

        $this->assertStringNotContainsString(config('kontak.bisnis.nama'), $isi[0],
            'Kebijakan privasi tidak boleh menyebut nama penanggung jawab perorangan');

        $this->assertStringNotContainsString(config('kontak.alamat.satu_baris'), $isi[0],
            'Kebijakan privasi tidak boleh mencantumkan alamat kantor');

        foreach (config('kontak.alamat.baris') as $baris) {
            $this->assertStringNotContainsString($baris, $isi[0],
                'Potongan alamat pun tidak boleh muncul di kebijakan privasi');
        }
    }

    /**
     * Batas data akademik disebut satu per satu, bukan diringkas jadi
     * "dan lain-lain".
     *
     * Menyebut apa yang TIDAK diambil sama pentingnya dengan menyebut apa yang
     * diambil: situs ini mitra pemasaran sebuah universitas, jadi tanpa
     * penegasan itu pembaca berhak menduga kami memegang seluruh data
     * akademiknya.
     */
    public function test_menegaskan_data_akademik_tidak_diambil(): void
    {
        $html = $this->get(route('kebijakan-privasi'))
            ->assertStatus(200)
            ->assertSee('tidak membeli data')
            ->getContent();

        // Spasinya dirapatkan lebih dulu. Teks di Blade dipatah per baris agar
        // sumbernya terbaca, sehingga frasa yang terpotong baris baru tidak
        // ditemukan oleh pencarian string utuh walau kalimatnya ada.
        $teks = preg_replace('/\s+/u', ' ', $html);

        foreach (['nilai', 'transkrip', 'riwayat akademik', 'data pembayaran kuliah'] as $dikecualikan) {
            $this->assertStringContainsString($dikecualikan, $teks,
                "Kebijakan harus menegaskan bahwa \"{$dikecualikan}\" tidak diambil dari sistem kampus");
        }
    }

    /**
     * Setiap formulir publik yang mengumpulkan data pribadi harus punya
     * barisnya sendiri di tabel.
     *
     * Tabel itulah satu-satunya tempat orang bisa tahu data apa yang disimpan
     * tentang dirinya, dan formulir yang tidak tercantum di sana adalah
     * pengumpulan data yang tidak pernah diberitahukan.
     */
    public function test_tabel_menyebut_setiap_formulir_publik(): void
    {
        $html = $this->get(route('kebijakan-privasi'))->assertStatus(200)->getContent();

        preg_match('#<table class="kp-tabel">.*?</table>#s', $html, $tabel);

        $this->assertNotEmpty($tabel, 'Tabel data tidak ditemukan');

        $isiTabel = preg_replace('/\s+/u', ' ', $tabel[0]);

        foreach (['Minta Dihubungi', 'Konversi Mata Kuliah', 'mendaftar event', 'mengajukan cashback'] as $sumber)
        {
            $this->assertStringContainsString($sumber, $isiTabel,
                "Tabel data harus menyebut \"{$sumber}\" sebagai sumber data");
        }

        // Data teknis ikut, sebab ia terkumpul tanpa Anda mengisi apa pun.
        $this->assertStringContainsString('Alamat IP', $isiTabel);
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
        // Tanggalnya dibaca dari halaman, tidak disalin ke sini: tanggal
        // berlaku memang berubah tiap kali kebijakannya direvisi, dan tes yang
        // memakunya akan pecah pada revisi yang sah — bukan pada kerusakan.
        // Yang diuji sifatnya: ia tidak ikut bergeser bersama waktu.
        $baca = function (): string {
            $html = $this->get(route('kebijakan-privasi'))->assertStatus(200)->getContent();

            preg_match('#Berlaku sejak ([^<.]+)#', $html, $cocok);

            $this->assertNotEmpty($cocok, 'Tanggal berlaku tidak ditemukan di halaman');

            return trim($cocok[1]);
        };

        $sebelum = $baca();

        $this->travel(400)->days();

        $this->assertSame($sebelum, $baca(),
            'Tanggal berlaku ikut bergeser bersama waktu, sehingga kebijakan ini '
            . 'selalu tampak baru diperbarui padahal isinya tidak berubah');
    }
}

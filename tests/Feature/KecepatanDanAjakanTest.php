<?php

namespace Tests\Feature;

use App\Support\Aset;
use Tests\TestCase;

/**
 * Dua hal yang dikerjakan bersamaan dan saling bergantung:
 *
 *   1. Penanda versi pada tautan CSS/JS, yang membuat cache satu tahun di
 *      public/.htaccess aman.
 *   2. Tombol ajakan di hero beranda, yang sebelumnya satu-satunya tombol di
 *      atas layar justru membawa pengunjung menjauh dari cara menghubungi
 *      kami.
 *
 * Keduanya mudah hilang tanpa disadari. Penanda versi hilang begitu seseorang
 * menulis asset() lagi — tidak ada yang tampak rusak saat itu juga, dan
 * akibatnya baru muncul berminggu-minggu kemudian sebagai "tampilannya rusak
 * di HP saya" dari pengunjung yang perambannya masih memegang CSS lama.
 * Aturan .htaccess hilang begitu berkasnya ditimpa dari salinan lain.
 */
class KecepatanDanAjakanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Aset::lupakan();
    }

    /**
     * Isi public/.htaccess TANPA baris komentarnya.
     *
     * Komentarnya dibuang, bukan dibiarkan. Berkas itu penuh keterangan yang
     * menyebut nama directive-nya — termasuk yang sengaja TIDAK dipakai — dan
     * pemeriksaan "tidak boleh ada X" akan gagal hanya karena X disebut dalam
     * kalimat yang menjelaskan kenapa X tidak dipakai. Versi pertama tes ini
     * gagal persis karena itu.
     */
    private function htaccess(): string
    {
        $jalur = public_path('.htaccess');

        $this->assertFileExists($jalur, 'public/.htaccess hilang.');

        $baris = preg_split('/\R/', (string) file_get_contents($jalur)) ?: [];

        return implode("\n", array_filter(
            $baris,
            fn ($satu) => ! str_starts_with(ltrim($satu), '#')
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Penanda versi aset
    |--------------------------------------------------------------------------
    */

    public function test_tautan_aset_membawa_penanda_versi_dari_waktu_ubah_berkas(): void
    {
        $hasil = Aset::v('assets/css/style.css');

        $this->assertStringContainsString(
            '?v='.filemtime(public_path('assets/css/style.css')),
            $hasil,
            'Penanda versi harus berasal dari waktu ubah berkasnya, supaya '
            .'alamatnya berganti sendiri setiap berkasnya disunting.'
        );
    }

    public function test_penanda_versi_berganti_saat_berkasnya_disunting(): void
    {
        $nama = 'assets/uji-penanda-versi-'.uniqid().'.css';
        $jalur = public_path($nama);

        // clearstatcache() wajib di antara keduanya. PHP menyimpan hasil
        // filemtime() per permintaan, jadi tanpa ini pembacaan kedua
        // mengembalikan waktu yang sama dan tesnya lulus palsu — atau, seperti
        // yang terjadi pada versi pertama tes ini, gagal palsu.
        file_put_contents($jalur, '/* satu */');
        touch($jalur, 1700000000);
        clearstatcache(true, $jalur);
        Aset::lupakan();
        $sebelum = Aset::v($nama);

        file_put_contents($jalur, '/* dua */');
        touch($jalur, 1700000001);
        clearstatcache(true, $jalur);
        Aset::lupakan();
        $sesudah = Aset::v($nama);

        unlink($jalur);

        $this->assertNotSame($sebelum, $sesudah,
            'Berkas yang isinya berubah harus menghasilkan alamat yang berbeda, '
            .'kalau tidak peramban tetap memakai salinan lamanya selama setahun.');
    }

    public function test_berkas_yang_tidak_ada_tetap_menghasilkan_alamat_tanpa_galat(): void
    {
        $hasil = Aset::v('assets/css/berkas-yang-memang-tidak-ada.css');

        // Tautan yang salah ketik harus berakhir sebagai satu berkas 404 di
        // konsol peramban, bukan sebagai halaman yang gagal dimuat seluruhnya.
        $this->assertStringNotContainsString('?v=', $hasil);
        $this->assertStringContainsString('berkas-yang-memang-tidak-ada.css', $hasil);
    }

    public function test_seluruh_css_dan_js_di_beranda_berversi(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/(?:href|src)="([^"]*\/assets\/[^"]*\.(?:css|js))(\?[^"]*)?"/i',
            $html, $cocok, PREG_SET_ORDER);

        $this->assertNotEmpty($cocok, 'Tidak ada tautan CSS/JS yang ditemukan di beranda.');

        foreach ($cocok as $satu) {
            $this->assertArrayHasKey(2, $satu,
                'Tautan tanpa penanda versi: '.$satu[1].' — pakai App\Support\Aset::v(), '
                .'bukan asset(). Cache satu tahun di public/.htaccess membuat berkas ini '
                .'tertahan di peramban pengunjung sampai setahun ke depan.');

            $this->assertMatchesRegularExpression('/^\?v=\d+$/', $satu[2],
                'Penanda versi pada '.$satu[1].' bentuknya tidak dikenali.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Aturan kompresi dan cache
    |--------------------------------------------------------------------------
    */

    public function test_htaccess_mengaktifkan_kompresi_untuk_css_dan_js(): void
    {
        $isi = $this->htaccess();

        $this->assertStringContainsString('AddOutputFilterByType DEFLATE text/css', $isi);
        $this->assertStringContainsString('AddOutputFilterByType DEFLATE application/javascript', $isi);
        $this->assertStringContainsString('AddOutputFilterByType DEFLATE text/html', $isi);
    }

    public function test_htaccess_tidak_menggzip_woff2(): void
    {
        // woff dan woff2 sudah terkompresi di dalam formatnya sendiri. Menggzip
        // ulang hanya membakar CPU server dan kadang justru menambah ukurannya.
        $this->assertStringNotContainsString('DEFLATE font/woff', $this->htaccess());
    }

    public function test_htaccess_tidak_menyimpan_halaman_html_di_peramban(): void
    {
        $this->assertStringContainsString(
            'ExpiresByType text/html "access plus 0 seconds"',
            $this->htaccess(),
            'Halaman di situs ini dihasilkan Laravel dan isinya berubah terus. '
            .'Halaman yang tersimpan di peramban berarti pengunjung membaca '
            .'pengumuman kedaluwarsa tanpa cara apa pun untuk menyadarinya.'
        );
    }

    public function test_htaccess_tidak_memasang_aturan_cache_bawaan(): void
    {
        // ExpiresDefault akan menyambar juga jenis berkas yang tidak terdaftar,
        // termasuk unduhan dan lampiran.
        $this->assertStringNotContainsString('ExpiresDefault', $this->htaccess());
    }

    public function test_penjaga_modul_kompresi_bersarang(): void
    {
        $isi = $this->htaccess();

        // AddOutputFilterByType berasal dari mod_filter, penyaring DEFLATE dari
        // mod_deflate. Kalau hanya mod_deflate yang diperiksa dan mod_filter
        // tidak ada, directive-nya tidak dikenali dan SELURUH situs berbalas
        // 500 — tanpa cara memperbaikinya selain lewat File Manager.
        $this->assertMatchesRegularExpression(
            '/<IfModule mod_deflate\.c>\s*\n\s*<IfModule mod_filter\.c>/',
            $isi,
            'Blok kompresi harus dijaga mod_deflate DAN mod_filter sekaligus.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ajakan di hero beranda
    |--------------------------------------------------------------------------
    */

    public function test_hero_beranda_memuat_tombol_whatsapp_dan_minta_dihubungi(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Hanya bagian hero yang diperiksa. Tautan WhatsApp ada di banyak tempat
        // lain di halaman ini — termasuk tombol melayang — jadi memeriksa seluruh
        // halaman akan tetap lulus walau tombol hero-nya dihapus.
        $hero = $this->potongHero($html);

        $this->assertStringContainsString('wa.me/'.config('kontak.cs.wa'), $hero,
            'Hero beranda harus memuat tombol WhatsApp. Tanpa itu, satu-satunya '
            .'tombol yang terlihat di ponsel sebelum menggulir membawa pengunjung '
            .'menjauh dari cara menghubungi kami.');

        $this->assertStringContainsString(route('minta-dihubungi'), $hero,
            'Hero beranda harus memuat tautan ke formulir Minta Dihubungi.');
    }

    public function test_tombol_whatsapp_hero_terbuka_di_tab_baru_dengan_aman(): void
    {
        $hero = $this->potongHero($this->get('/')->assertOk()->getContent());

        $this->assertMatchesRegularExpression('/hero_aksi__wa/', $hero);

        // target="_blank" tanpa rel="noopener" memberi halaman tujuan akses ke
        // window.opener, dan dengan itu kemampuan mengganti alamat tab asalnya.
        $this->assertStringContainsString('rel="noopener"', $hero);
    }

    public function test_beranda_memangkas_tinggi_hero_di_ponsel(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Dengan ukuran bawaan tema, tombolnya baru mulai sekitar 550px dari
        // atas di layar selebar 360px — di bawah garis lipatan pada ponsel yang
        // tinggi tampilannya sekitar 560-600px.
        $this->assertStringContainsString('.home_content { padding-top: 90px; }', $html,
            'Pemangkasan padding hero di ponsel hilang. Tanpa itu tombol ajakan '
            .'kembali jatuh di bawah garis lipatan.');
    }

    public function test_tinggi_hero_mengikuti_isinya(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Tema memberi .home_bg tinggi TEPAT 700px sekaligus overflow:hidden.
        // Dengan tiga ajakan yang membungkus ke baris kedua, baris terakhir
        // jatuh di luar 700px dan terpotong di tengah hurufnya — tanpa bilah
        // gulir atau tanda apa pun bahwa ada yang hilang.
        $this->assertStringContainsString('min-height: 700px;', $html,
            'Patokan tinggi hero harus berupa min-height, bukan height. Dengan '
            .'height mati dan overflow:hidden, isi yang bertambah panjang '
            .'terpotong diam-diam.');

        $this->assertMatchesRegularExpression(
            '/\.home_bg\s*\{[^}]*height:\s*auto/',
            $html,
            'Tinggi mati tema harus dilepas lebih dulu, kalau tidak min-height '
            .'tidak berpengaruh sama sekali.'
        );
    }

    public function test_menu_dan_hero_muat_satu_layar_di_desktop(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // partials/navbar membuka .top_header_banner dan layouts/app menutupnya
        // tepat setelah hero, jadi pembungkus itu berisi menu dan hero saja.
        $this->assertStringContainsString('min-height: 100svh;', $html,
            'Menu + hero harus dipatok setinggi satu layar, kalau tidak gambar '
            .'hero-nya sendiri sudah menuntut gulir.');

        // Nol di tengah: hero boleh melar melebihi jatahnya kalau isinya lebih
        // tinggi. Tanpa itu, overflow:hidden memotongnya lagi di layar pendek.
        $this->assertStringContainsString('flex: 1 0 auto;', $html);
    }

    public function test_maskot_tidak_melebihi_tinggi_hero(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Tingginya dipatok 650px lewat atribut style di HTML-nya. Begitu hero
        // mengikuti tinggi layar, pada laptop berlayar pendek jatah hero turun
        // di bawah 650px — dan karena maskotnya ditempel ke DASAR bagian ini,
        // kelebihannya terpotong dari ATAS: kepalanya hilang.
        $this->assertStringContainsString('max-height: 100% !important;', $html,
            'Maskot harus dibatasi setinggi hero-nya. !important wajib: '
            .'lawannya atribut style sebaris.');
    }

    public function test_judul_hero_mengecil_mengikuti_lebar_layar(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Lebar kolom judul tidak turun mulus: .container tema melebar
        // bertingkat, sehingga pada 1366px — lebar laptop paling umum — judul
        // 80px patah menjadi tiga baris dan mendorong tombolnya keluar layar.
        $this->assertMatchesRegularExpression(
            '/font-size:\s*clamp\(\d+px,\s*[\d.]+vw,\s*\d+px\)/',
            $html,
            'Ukuran judul hero harus mengikuti lebar layar, bukan dipatok satu '
            .'angka. Angka pastinya boleh disetel ulang saat judulnya berganti '
            .'panjang — yang dijaga di sini bentuknya, bukan nilainya.'
        );
    }

    public function test_tombol_melayang_berada_di_sudut_bawah(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Pembungkus DAN gayanya, bukan sekadar nama kelasnya.
        //
        // Versi pertama tes ini hanya mencari kata "aksi_melayang" dan lulus
        // padahal blok <style> beserta <div> pembungkusnya tidak ikut
        // ter-render sama sekali: komentar Blade di atasnya tertutup dengan
        // "*/" alih-alih "--}}", sehingga Blade menelan semuanya sampai
        // komentar berikutnya. Yang tersisa di halaman hanya dua tautan tanpa
        // gaya apa pun, menumpuk di ujung bawah badan halaman. Nama kelas tetap
        // muncul karena masih tertulis di atribut class kedua tautan itu.
        $this->assertStringContainsString('<div class="aksi_melayang">', $html,
            'Pembungkus tombol melayang tidak ter-render.');

        $this->assertStringContainsString('.aksi_melayang__wa {', $html,
            'Gaya tombol melayang tidak ter-render.');

        $this->assertStringContainsString('#topcontrol {', $html,
            'Pemindahan tombol "ke atas" ke sudut kiri tidak ter-render, '
            .'sehingga ia menumpuk di atas tombol WhatsApp.');

        // Dulu dipatok di top:50% — menutupi teks di bagian paling terbaca dari
        // layar, sekaligus di tempat yang paling sulit dijangkau jempol.
        $this->assertStringNotContainsString('top:50%;right:25px', $html);
    }

    /**
     * Isi <section id="home"> saja.
     */
    private function potongHero(string $html): string
    {
        $mulai = strpos($html, '<section id="home"');
        $this->assertNotFalse($mulai, 'Bagian hero beranda tidak ditemukan.');

        $akhir = strpos($html, '</section>', $mulai);
        $this->assertNotFalse($akhir, 'Penutup bagian hero beranda tidak ditemukan.');

        return substr($html, $mulai, $akhir - $mulai);
    }
}

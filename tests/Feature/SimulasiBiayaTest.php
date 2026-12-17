<?php

namespace Tests\Feature;

use App\Support\Referral as R;
use Tests\TestCase;

class SimulasiBiayaTest extends TestCase
{
    public function test_simulasi_tampil_di_beranda(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('id="simulasi-biaya"', false)
            ->assertSee('Tanpa Kode Referal')
            ->assertSee('Dengan Kode Referal')
            ->assertSee('id="simKode"', false)
            ->assertSee('Hitung Sendiri Hematnya');
    }

    public function test_dua_skema_pembayaran_tersedia(): void
    {
        $this->get('/')
            ->assertSee('data-sim-panel="lunas"', false)
            ->assertSee('data-sim-panel="cicilan"', false)
            ->assertSee('Bayar Lunas')
            ->assertSee('Cicil '.R::jumlahCicilan().'x');
    }

    /**
     * Panel "dengan kode" harus terkunci sebelum kode diisi, dan versi
     * terbukanya tetap dirender di server — JavaScript hanya menampilkannya.
     */
    public function test_panel_dengan_kode_terkunci_sebelum_kode_diisi(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $this->assertStringContainsString('data-sim-terkunci', $html);
        $this->assertStringContainsString('data-sim-terbuka hidden', $html);
        $this->assertStringContainsString('Masukkan kode referal di atas', $html);
    }

    /**
     * Setiap nominal harus menyebut pemberinya. Panel cicilan pernah hanya
     * menulis "potongan Rp500.000 - cashback Rp100.000" tanpa menyebut siapa
     * yang memberi, padahal panel lunas menyebutkannya — pembaca jadi mengira
     * keduanya dari UNSIA.
     */
    public function test_kedua_panel_menyebut_pemberi_tiap_nominal(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        foreach (['lunas', 'cicilan'] as $skema) {
            // Ambil hanya isi panel yang sedang diperiksa.
            $pola = '#data-sim-panel="' . $skema . '".*?(?=data-sim-panel="|$)#s';

            $this->assertMatchesRegularExpression($pola, $html, "Panel $skema tidak ditemukan");

            preg_match($pola, $html, $cocok);

            // Diperiksa sebagai teks yang dibaca pengunjung, bukan markup —
            // kedua panel menyusun kalimatnya dengan tag yang berbeda.
            $teks = preg_replace('/\s+/', ' ', strip_tags($cocok[0]));

            // "(?! Story)" penting: tanpa itu, sebutan "dari UNSIA Story"
            // saja sudah membuat pemeriksaan potongan ikut lolos.
            $this->assertMatchesRegularExpression(
                '/potongan[^.]{0,60}dari UNSIA(?! Story)/i',
                $teks,
                "Panel $skema tidak menyebut potongan berasal dari UNSIA"
            );

            $this->assertMatchesRegularExpression(
                '/cashback[^.]{0,60}dari UNSIA Story/i',
                $teks,
                "Panel $skema tidak menyebut cashback berasal dari UNSIA Story"
            );
        }
    }

    /**
     * Pemeriksaan di atas lolos hanya dari subjudul panel, padahal yang semula
     * kurang justru baris rincian cicilannya sendiri. Tes ini mengunci baris
     * itu secara khusus.
     */
    public function test_baris_rincian_cicilan_menyebut_pemberi_tiap_nominal(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        // Ambil baris rincian di dalam panel cicilan: isi <small> pada baris
        // cicilan tempat potongan diproses.
        preg_match('#data-sim-panel="cicilan".*?(?=data-sim-panel="|$)#s', $html, $panel);
        preg_match_all('#<small[^>]*>(.*?)</small>#s', $panel[0] ?? '', $rincian);

        $this->assertNotEmpty($rincian[1], 'Baris rincian cicilan tidak ditemukan.');

        $gabungan = preg_replace('/\s+/', ' ', strip_tags(implode(' | ', $rincian[1])));

        $this->assertMatchesRegularExpression(
            '/potongan[^|]{0,60}dari UNSIA(?! Story)/i',
            $gabungan,
            'Baris rincian cicilan tidak menyebut potongan berasal dari UNSIA'
        );

        $this->assertMatchesRegularExpression(
            '/cashback[^|]{0,60}dari UNSIA Story/i',
            $gabungan,
            'Baris rincian cicilan tidak menyebut cashback berasal dari UNSIA Story'
        );
    }

    // ------------------------------------- keterangan Bantuan Pendidikan

    /** Simpul keterangan Bantuan Pendidikan di dalam simulasi. */
    private function simpulBantuan(string $html): \DOMElement
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $simpul = (new \DOMXPath($dom))->query('//div[@data-sim-bantuan]');

        $this->assertSame(
            1, $simpul->length,
            'Keterangan Bantuan Pendidikan harus ada tepat satu di simulasi'
        );

        return $simpul->item(0);
    }

    public function test_simulasi_menyebut_bantuan_pendidikan(): void
    {
        $teks = preg_replace('/\s+/', ' ', $this->simpulBantuan(
            $this->get('/')->assertStatus(200)->getContent()
        )->textContent);

        $this->assertStringContainsString(config('bantuan.nama'), $teks);
        $this->assertStringContainsString('berkesempatan mengikuti seleksi', $teks);
    }

    /**
     * KETERANGANNYA HARUS DI LUAR KEDUA PANEL DAN DI LUAR BLOK TERSEMBUNYI.
     *
     * Di dalam panel, ia hanya tampil di satu skema pembayaran — tertulis di
     * panel lunas, ia lenyap begitu pengunjung menekan "Cicil 3x". Di dalam
     * blok data-sim-terbuka, ia baru muncul setelah kode diketik, padahal
     * justru inilah salah satu alasan untuk mengetiknya.
     *
     * Diperiksa lewat struktur DOM-nya, bukan urutan teks: hanya leluhurnya
     * yang membuktikan letaknya, dan pemeriksaan posisi di dalam teks mentah
     * tetap hijau walau simpulnya bersarang di tempat yang salah.
     */
    public function test_keterangan_bantuan_di_luar_panel_dan_selalu_tampak(): void
    {
        $simpul = $this->simpulBantuan($this->get('/')->assertStatus(200)->getContent());

        for ($induk = $simpul->parentNode; $induk instanceof \DOMElement; $induk = $induk->parentNode) {
            $this->assertFalse(
                $induk->hasAttribute('data-sim-panel'),
                'Keterangan Bantuan Pendidikan berada di dalam panel skema pembayaran, '
                .'sehingga hilang saat skema lain dipilih'
            );

            $this->assertFalse(
                $induk->hasAttribute('data-sim-terkunci') || $induk->hasAttribute('data-sim-terbuka'),
                'Keterangan Bantuan Pendidikan bergantung pada kode yang sudah diketik'
            );

            $this->assertFalse(
                $induk->hasAttribute('hidden'),
                'Keterangan Bantuan Pendidikan berada di dalam blok yang tersembunyi'
            );
        }
    }

    /**
     * Bantuan ini TIDAK boleh tampak sebagai bagian dari hitungan.
     *
     * Potongan dan cashback pasti diterima setiap pengguna kode; bantuan ini
     * harus diseleksi dan belum tentu didapat. Menyebut nominal di keterangan
     * yang berdiri tepat di bawah angka "Hemat" membuat pembaca menjumlahkan
     * keduanya, dan itu janji yang tidak bisa ditepati. Besaran dan kuotanya
     * memang tidak disebut di mana pun — aturan yang sudah tertulis di
     * config/bantuan.php.
     */
    public function test_keterangan_bantuan_tidak_menyebut_nominal(): void
    {
        $teks = preg_replace('/\s+/', ' ', $this->simpulBantuan(
            $this->get('/')->assertStatus(200)->getContent()
        )->textContent);

        $this->assertDoesNotMatchRegularExpression(
            '/Rp\s?\.?\s?\d/i',
            $teks,
            'Keterangan Bantuan Pendidikan tidak boleh menyebut nominal'
        );

        $this->assertDoesNotMatchRegularExpression(
            '/\d+\s?(ribu|juta)/i',
            $teks,
            'Keterangan Bantuan Pendidikan tidak boleh menyebut nominal'
        );
    }

    /** Harus menyatakan sendiri bahwa nilainya tidak ikut dihitung. */
    public function test_keterangan_bantuan_menyatakan_tidak_ikut_dihitung(): void
    {
        $teks = preg_replace('/\s+/', ' ', $this->simpulBantuan(
            $this->get('/')->assertStatus(200)->getContent()
        )->textContent);

        $this->assertStringContainsString('tidak ikut dihitung', $teks);
        $this->assertStringContainsString('bukan bantuan yang otomatis diterima', $teks);
    }

    public function test_keterangan_bantuan_menautkan_halaman_programnya(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee(route('bantuan-pendidikan'), false);
    }

    /**
     * Bentuk ringkas dipakai di kalimat mengalir seperti disclaimer footer.
     * Ia tetap dihitung dari config, supaya nominal di prosa tidak bisa
     * tertinggal saat angkanya berubah.
     */
    public function test_bentuk_ringkas_nominal(): void
    {
        $this->assertSame('500 ribu', R::ribu(500_000));
        $this->assertSame('100 ribu', R::ribu(100_000));
        $this->assertSame('600 ribu', R::ribu(600_000));

        // Bulat jutaan tidak boleh keluar sebagai "3.000 ribu".
        $this->assertSame('3 juta', R::ribu(3_000_000));
        $this->assertSame('2 juta', R::ribu(2_000_000));

        // Yang tidak bulat ribuan jatuh ke format rupiah biasa.
        $this->assertSame('Rp1.500', R::ribu(1_500));
        $this->assertSame('Rp750', R::ribu(750));
    }

    /**
     * Disclaimer footer menyebut nominal potongan dalam kalimat mengalir.
     * Nominalnya harus mengikuti config, bukan ditulis lepas.
     */
    public function test_disclaimer_footer_menyebut_potongan_dan_sumbernya(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match('#<strong>Disclaimer:</strong>(.*?)</p>#s', $html, $cocok);

        $this->assertNotEmpty($cocok, 'Disclaimer tidak ditemukan di footer.');

        $teks = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cocok[1]))));

        $this->assertStringContainsString(
            'dikelola secara independen oleh '.config('kontak.bisnis.nama'),
            $teks
        );

        $this->assertStringContainsString(
            'potongan biaya UKT '.R::ribu(R::potongan()).' dari UNSIA',
            $teks
        );

        $this->assertStringContainsString(
            'cashback '.R::ribu(R::cashback()).' dari UNSIA Story',
            $teks
        );
    }

    public function test_hitungan_lunas_benar(): void
    {
        $this->assertSame(3_000_000, R::ukt());
        $this->assertSame(2_500_000, R::setelahPotongan());
        $this->assertSame(2_400_000, R::biayaBersih());
        $this->assertSame(600_000, R::totalManfaat());

        $this->get('/')
            ->assertSee(R::rupiah(R::ukt()))
            ->assertSee(R::rupiah(R::setelahPotongan()))
            ->assertSee(R::rupiah(R::biayaBersih()))
            ->assertSee(R::rupiah(R::totalManfaat()));
    }

    /**
     * Potongan dan cashback tidak dibagi rata: keduanya baru dikurangkan pada
     * cicilan ke-3, sehingga dua cicilan pertama tetap penuh.
     */
    public function test_potongan_hanya_pada_cicilan_terakhir(): void
    {
        $rincian = R::rincianCicilan();

        $this->assertCount(3, $rincian);

        $this->assertSame(1_000_000, $rincian[0]['dengan_kode'], 'Cicilan 1 harus penuh');
        $this->assertSame(1_000_000, $rincian[1]['dengan_kode'], 'Cicilan 2 harus penuh');
        $this->assertSame(400_000, $rincian[2]['dengan_kode'], 'Cicilan 3 = 1jt - 500rb - 100rb');

        $this->assertSame(0, $rincian[0]['potongan']);
        $this->assertSame(0, $rincian[1]['potongan']);
        $this->assertSame(500_000, $rincian[2]['potongan']);
        $this->assertSame(100_000, $rincian[2]['cashback']);
    }

    /**
     * Dua skema harus bermuara ke angka yang sama. Kalau tidak, salah satu
     * panel menjanjikan hal yang berbeda dari panel sebelahnya.
     */
    public function test_total_cicilan_sama_dengan_bayar_lunas(): void
    {
        $rincian = R::rincianCicilan();

        $this->assertSame(
            R::ukt(),
            array_sum(array_column($rincian, 'tanpa_kode')),
            'Total cicilan tanpa kode harus sama dengan UKT'
        );

        $this->assertSame(
            R::biayaBersih(),
            array_sum(array_column($rincian, 'dengan_kode')),
            'Total cicilan dengan kode harus sama dengan biaya bersih'
        );
    }

    /** Pembagian cicilan tidak boleh menghilangkan rupiah karena pembulatan. */
    public function test_pembagian_cicilan_tidak_kehilangan_rupiah(): void
    {
        foreach ([3_000_000, 3_000_001, 2_999_999, 1_000_000] as $ukt) {
            config(['referral.ukt' => $ukt]);

            $this->assertSame(
                $ukt,
                array_sum(array_column(R::rincianCicilan(), 'tanpa_kode')),
                "UKT $ukt tidak terbagi utuh"
            );
        }
    }

    /**
     * Angka yang sama masih ditulis sebagai prosa di beberapa halaman. Tes ini
     * mengikat prosa itu ke config/referral.php, supaya tidak bisa menyimpang
     * diam-diam — persis yang pernah terjadi pada "Rp150rb" di beranda.
     */
    public function test_prosa_di_halaman_sesuai_dengan_config(): void
    {
        foreach (['/', '/tentang-kode-referral', '/kode-referral-unsia-tubel'] as $url) {
            $this->get($url)
                ->assertStatus(200)
                ->assertSee(R::rupiah(R::potongan()))
                ->assertSee(R::rupiah(R::cashback()))
                ->assertSee(R::rupiah(R::totalManfaat()));
        }
    }

    public function test_kode_yang_diminta_sama_dengan_kode_yang_diiklankan(): void
    {
        $this->assertSame('unsia.my.id', R::kode());

        $this->get('/')->assertSee(R::kode());
    }

    /** Skrip simulasi tidak boleh menghitung sendiri, hanya menampilkan. */
    public function test_javascript_tidak_mengandung_nominal(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match_all('#<script>(.*?)</script>#s', $html, $skrip);

        foreach ($skrip[1] as $isi) {
            if (! str_contains($isi, 'simulasi-biaya')) {
                continue;
            }

            foreach ([R::ukt(), R::potongan(), R::cashback(), R::biayaBersih()] as $nominal) {
                $this->assertStringNotContainsString(
                    (string) $nominal,
                    $isi,
                    'Skrip simulasi memuat nominal; angka harus datang dari server saja.'
                );
            }

            return;
        }

        $this->fail('Skrip simulasi tidak ditemukan di beranda.');
    }
}

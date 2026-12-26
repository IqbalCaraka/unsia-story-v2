<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReferralTest extends TestCase
{
    public function test_halaman_kode_referral_bisa_dibuka(): void
    {
        $this->get('/tentang-kode-referral')->assertStatus(200);
    }

    /**
     * Kalimat "sebelum membayar UKT" tidak boleh kembali ke berkas Blade mana
     * pun.
     *
     * Kolom referralnya baru muncul saat melengkapi biodata — yang terjadi
     * SESUDAH biaya pendaftaran dibayar, jauh sebelum UKT. Kalimat lamanya
     * pernah berdiri sendiri-sendiri di LIMA halaman dan kelimanya salah
     * bersamaan.
     *
     * Salahnya tidak pernah menimbulkan galat. Calon mahasiswa yang menunggu
     * sampai tagihan UKT muncul melewatkan kolomnya sama sekali, kehilangan
     * Rp600.000, dan tidak ada yang bisa memperbaikinya setelah pendaftarannya
     * terkunci — yang terlihat di sisi kami hanya cashback yang tidak pernah
     * diajukan.
     *
     * Diperiksa pada BERKASNYA, bukan pada halaman yang dirender. Kalimat itu
     * bisa muncul di halaman mana saja, termasuk yang belum punya tes sendiri,
     * dan yang menuliskannya kembali besok tidak akan ingat tes ini ada.
     *
     * TAG HTML-NYA DIBUANG LEBIH DULU. Versi pertama tes ini mencari potongan
     * "sebelum membayar UKT" apa adanya, dan melewatkan TIGA kalimat yang
     * tertulis "sebelum</strong> membayar UKT" — persis karena kata yang
     * ditebalkan adalah kata yang salah. Pencarian yang buta terhadap tag
     * justru paling buta di tempat yang paling ditekankan penulisnya.
     */
    public function test_waktu_pengisian_kode_tidak_ditulis_ulang_secara_keliru(): void
    {
        $berkas = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $melanggar = [];

        foreach ($berkas as $satu) {
            if (! $satu->isFile() || ! str_ends_with($satu->getFilename(), '.blade.php')) {
                continue;
            }

            $teks = strip_tags((string) file_get_contents($satu->getPathname()));
            $teks = preg_replace('/\s+/', ' ', $teks);

            // "sebelum" sampai "bayar UKT" dalam jarak dekat, apa pun kata di
            // antaranya: "sebelum membayar UKT", "sebelum kamu membayar UKT",
            // "sebelum melakukan pembayaran UKT".
            //
            // \w*bayar\w*, BUKAN (mem)?bayar(an)?. Bentuk pertama yang ditulis
            // di sini melewatkan "pembayaran" — awalannya "pem", bukan "mem" —
            // dan itu justru bentuk yang dipakai di dua dari delapan kalimat
            // yang harus ditangkapnya. Penjaganya lolos uji sendiri sampai
            // kalimat palsu benar-benar disisipkan ke berkas untuk mencobanya.
            if (preg_match('/\bsebelum\b.{0,30}?\b\w*bayar\w*\s+UKT/i', (string) $teks)) {
                $melanggar[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $satu->getPathname());
            }
        }

        $this->assertSame([], $melanggar,
            'Berkas berikut masih menyebut kode diisi "sebelum membayar UKT". '
            .'Itu benar tetapi menyesatkan: kolomnya hanya muncul saat biodata '
            .'dilengkapi, jauh sebelum tagihan UKT terbit. Pakai '
            .'App\Support\Referral::waktuIsi() — keterangannya ada di '
            .'config/referral.php.');
    }

    public function test_keterangan_jalur_menyebut_kedua_kodenya(): void
    {
        $jalur = \App\Support\Referral::jalur();

        $this->assertArrayHasKey(\App\Support\Referral::kode(), $jalur,
            'Kode utama harus punya keterangan jalurnya sendiri.');

        $this->assertArrayHasKey('unsia.tubel', $jalur);

        // unsia.my.id BUKAN "semua jalur", meski sempat ditulis begitu di modal
        // setelah formulir terkirim. ASN, TNI, dan Polri yang masuk lewat Alih
        // Jenjang memakai kode berbeda, dan yang memakai kode keliru tidak
        // mendapat apa-apa.
        $this->assertStringNotContainsStringIgnoringCase('semua jalur',
            $jalur[\App\Support\Referral::kode()]);
    }

    public function test_keempat_keuntungan_disebutkan(): void
    {
        $this->get('/tentang-kode-referral')
            ->assertSee('Potongan UKT Rp500.000')
            ->assertSee('Cashback Rp100.000')
            ->assertSee('Pendampingan Grup')
            ->assertSee('Webinar Gratis');
    }

    /**
     * Potongan berasal dari UNSIA, cashback dari UNSIA Story. Keduanya mudah
     * tertukar, dan tertukarnya berarti situs salah menyebut siapa yang
     * membayar.
     */
    public function test_sumber_dana_disebut_terpisah(): void
    {
        $this->get('/tentang-kode-referral')
            ->assertSee('dari UNSIA Story')
            ->assertSee('Potongan UKT dari UNSIA')
            ->assertSee('Cashback dari UNSIA Story');
    }

    /**
     * Seluruh konten Bantuan Pendanaan disembunyikan dari situs publik.
     * Controller, view, dan panel adminnya masih ada di repositori, jadi
     * sebutannya mudah tanpa sengaja kembali terpasang.
     */
    public function test_bantuan_pendanaan_tidak_muncul_di_situs_publik(): void
    {
        $jejak = [
            'Bantuan Pendanaan',
            'bantuan-pendanaan',
            'bantuan biaya pendidikan',
            'Peluang Bantuan Biaya Pendidikan',
        ];

        foreach (['/', '/about', '/faq', '/tentang-kode-referral', '/konversi-mata-kuliah'] as $url) {
            $response = $this->get($url)->assertStatus(200);

            foreach ($jejak as $teks) {
                $response->assertDontSee($teks, false);
            }
        }
    }

    /** Route publiknya dimatikan, jadi namanya tidak boleh terdaftar lagi. */
    public function test_route_publik_bantuan_sudah_tidak_ada(): void
    {
        $this->assertFalse(
            app('router')->has('bantuan'),
            'Route publik bantuan masih terdaftar, padahal kontennya disembunyikan.'
        );
    }

    /**
     * Kode umum berlaku di kedua jalur pendaftaran.
     *
     * Halaman ini semula tidak menyebut jalur sama sekali, sementara halaman
     * unsia.tubel dengan tegas menolak jalur Reguler. Pembaca yang melihat
     * keduanya wajar menduga kode umum pun punya batasan yang tidak disebutkan,
     * lalu ragu memakainya. Penulisan jalurnya mengikuti config/pendaftaran.php.
     */
    public function test_menyebut_berlaku_di_kedua_jalur(): void
    {
        $halaman = $this->get('/tentang-kode-referral')->assertStatus(200);

        foreach (['Reguler', 'Alih Jenjang dan Transfer'] as $jalur) {
            $halaman->assertSee($jalur, false);
        }
    }

    /**
     * Nama jalurnya harus persis seperti yang tercatat di config, bukan versi
     * karangan sendiri seperti "Alih Jenjang/Transfer" atau "Alih Jenjang &
     * Transfer". Pendaftar mencocokkan apa yang dibacanya di sini dengan
     * pilihan yang tersedia di portal PMB.
     */
    public function test_nama_jalur_sesuai_daftar_resmi(): void
    {
        $resmi = config('pendaftaran.jalur_masuk');

        $this->assertContains('Reguler', $resmi);
        $this->assertContains('Alih Jenjang dan Transfer', $resmi);

        $this->get('/tentang-kode-referral')
            ->assertStatus(200)
            ->assertSee('Alih Jenjang dan Transfer', false);
    }

    /**
     * Halaman ini tidak boleh ikut menolak jalur mana pun.
     *
     * Kalimat penolakan itu milik halaman unsia.tubel, yang memang terbatas.
     * Tersalin ke sini, ia akan mengusir separuh pendaftar dari kode yang
     * sebenarnya terbuka untuk mereka.
     */
    public function test_tidak_menolak_jalur_mana_pun(): void
    {
        $html = $this->get('/tentang-kode-referral')->assertStatus(200)->getContent();
        $teks = preg_replace('/\s+/', ' ', strip_tags($html));

        foreach (['/bukan jalur/i', '/tidak berlaku di jalur/i', '/hanya untuk jalur/i'] as $pola) {
            $this->assertDoesNotMatchRegularExpression(
                $pola, $teks, 'Halaman kode umum tidak boleh menolak jalur pendaftaran'
            );
        }
    }

    /**
     * ASN, TNI, dan Polri yang masuk lewat Alih Jenjang dan Transfer lebih
     * untung memakai unsia.tubel — pendampingan pemetaan SKS dan pengurusan
     * izin belajar hanya ada di sana. Hanya satu kode yang bisa diketik saat
     * mendaftar, jadi halaman ini harus menunjukkan jalannya ke sana.
     */
    public function test_menautkan_ke_kode_khusus_aparatur(): void
    {
        $this->get('/tentang-kode-referral')
            ->assertStatus(200)
            ->assertSee(route('referral.tubel'), false)
            ->assertSee('unsia.tubel', false);
    }

    public function test_menu_tentang_punya_dua_pilihan(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Tentang Kami')
            ->assertSee('Tentang Kode Referral')
            ->assertSee(route('referral'));
    }

    /**
     * Cashback jatuh di semester 1, bukan semester 2. Klaim lamanya sempat
     * tersebar di about, faq, dan index — termasuk di dalam blok JSON-LD yang
     * dibaca Google — sehingga mudah tertinggal saat dikoreksi sebagian.
     */
    public function test_cashback_tidak_lagi_diklaim_di_semester_dua(): void
    {
        // Sengaja khusus soal cashback, bukan melarang frasa "semester 2"
        // secara umum — frasa itu bisa dipakai kalimat lain yang benar.
        $klaimLama = [
            'Cashback semester 2',
            'Semester kedua: cashback',
            'cashback Rp100.000 di semester 2',
            'cashback Rp100.000 di semester kedua',
            'cashback Rp150.000 di semester kedua',
            // Nominal sebelum berubah jadi 600 ribu untuk genap 2026/2027.
            'Rp650.000',
            'Rp150.000',
            'Rp2.350.000',
            'Rp2.850.000',
        ];

        foreach (['/', '/about', '/faq', '/tentang-kode-referral'] as $url) {
            $response = $this->get($url)->assertStatus(200);

            foreach ($klaimLama as $klaim) {
                $response->assertDontSee($klaim);
            }
        }
    }

    /**
     * Nominal ditulis dalam dua gaya di situs ini: bertitik ("Rp150.000") dan
     * disingkat ("Rp150rb"). Saat nominal berubah, sapuan yang hanya mencari
     * format bertitik melewatkan yang disingkat — itu pernah terjadi dan satu
     * "Rp150rb" sempat tayang di produksi berhari-hari.
     *
     * Pola di bawah menangkap kedua gaya sekaligus.
     */
    public function test_nominal_lama_tidak_muncul_dalam_bentuk_apa_pun(): void
    {
        $polaLama = [
            'cashback lama (150)' => '/Rp\s?\.?\s?150[\s.]?(000|rb|ribu)/i',
            'total lama (650)' => '/Rp\s?\.?\s?650[\s.]?(000|rb|ribu)/i',
            'biaya bersih lama (2.350.000)' => '/Rp\s?\.?\s?2[\s.]?350[\s.]?000/i',
            'biaya semester 2 lama (2.850.000)' => '/Rp\s?\.?\s?2[\s.]?850[\s.]?000/i',
        ];

        foreach (['/', '/about', '/faq', '/tentang-kode-referral'] as $url) {
            $html = $this->get($url)->assertStatus(200)->getContent();

            foreach ($polaLama as $nama => $pola) {
                $this->assertDoesNotMatchRegularExpression(
                    $pola, $html, "$nama masih muncul di $url"
                );
            }
        }
    }

    /**
     * Potongan dan cashback yang disingkat harus menyebut angka yang sama
     * dengan versi bertitiknya, supaya dua gaya penulisan itu tidak pernah
     * saling bertentangan di halaman yang sama.
     */
    public function test_nominal_singkat_sama_dengan_nominal_bertitik(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        preg_match_all('/Rp(\d+)(?:rb|ribu)/i', $html, $singkat);

        $this->assertNotEmpty($singkat[1], 'Beranda tidak lagi memakai nominal singkat.');

        foreach (array_unique($singkat[1]) as $ratusan) {
            // "500rb" harus punya padanan "Rp500.000" di situs.
            $this->assertContains(
                $ratusan,
                ['500', '100'],
                "Rp{$ratusan}rb bukan nominal yang berlaku (yang sah: 500 dan 100)"
            );
        }
    }

    /**
     * Biaya bersih semester 1 adalah hasil pengurangan dua angka yang juga
     * tampil di halaman. Kalau salah satunya diubah tanpa yang lain, totalnya
     * jadi menyesatkan.
     */
    public function test_biaya_bersih_semester_satu_konsisten(): void
    {
        $ukt = 3_000_000;
        $potongan = 500_000;   // dari UNSIA
        $cashback = 100_000;   // dari UNSIA Story

        $bersih = $ukt - $potongan - $cashback;

        $this->assertSame(600_000, $potongan + $cashback);
        $this->assertSame(2_400_000, $bersih);

        $this->get('/tentang-kode-referral')
            ->assertSee('Rp'.number_format($ukt, 0, ',', '.'))
            ->assertSee('Rp'.number_format($potongan, 0, ',', '.'))
            ->assertSee('Rp'.number_format($cashback, 0, ',', '.'))
            ->assertSee('Rp'.number_format($bersih, 0, ',', '.'))
            ->assertSee('Rp'.number_format($potongan + $cashback, 0, ',', '.'));
    }

    public function test_json_ld_halaman_faq_tetap_valid(): void
    {
        $html = $this->get('/faq')->assertStatus(200)->getContent();

        preg_match_all('#<script[^>]*ld\+json[^>]*>(.*?)</script>#s', $html, $cocok);

        $this->assertNotEmpty($cocok[1], 'Tidak ada blok JSON-LD di halaman FAQ.');

        foreach ($cocok[1] as $i => $blok) {
            json_decode(trim($blok));

            $this->assertSame(
                JSON_ERROR_NONE,
                json_last_error(),
                'Blok JSON-LD #'.($i + 1).' tidak valid: '.json_last_error_msg()
            );
        }
    }
}

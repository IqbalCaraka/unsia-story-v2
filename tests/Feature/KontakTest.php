<?php

namespace Tests\Feature;

use Tests\TestCase;

class KontakTest extends TestCase
{
    /**
     * Nomor CS tersimpan dua kali: satu untuk dibaca pengunjung dan satu
     * untuk tautan wa.me. Keduanya pernah tidak sinkron sebesar satu digit
     * tanpa terdeteksi, sehingga setiap tombol WhatsApp di situs mengarah
     * ke nomor yang bukan milik kami. Tes ini mengunci keduanya.
     */
    /**
     * Diperiksa untuk SEMUA kontak yang punya dua bentuk, bukan hanya CS.
     * Nomor baru yang ditambahkan nanti ikut terjaga tanpa perlu menulis tes
     * lagi — dan bahaya tidak sinkronnya persis sama untuk nomor mana pun.
     *
     * @return array<string, array{telepon: string, wa: string}>
     */
    private function kontakBernomor(): array
    {
        return array_filter(
            config('kontak'),
            fn ($data) => is_array($data) && isset($data['telepon'], $data['wa'])
        );
    }

    public function test_nomor_cs_yang_tampil_sama_dengan_nomor_di_tautan_wa(): void
    {
        $kontak = $this->kontakBernomor();

        $this->assertNotEmpty($kontak, 'Tidak ada kontak bernomor yang ditemukan di config/kontak.php');

        foreach ($kontak as $kunci => $data) {
            // "+62 813-333-1686" -> "628133331686"
            $tampilDinormalkan = preg_replace('/[^0-9]/', '', $data['telepon']);

            $this->assertSame(
                $tampilDinormalkan,
                $data['wa'],
                "Nomor \"{$kunci}\" tidak sinkron: yang tampil \"{$data['telepon']}\" menjadi "
                ."\"{$tampilDinormalkan}\", sedangkan tautan wa.me memakai \"{$data['wa']}\". "
                .'Perbaiki config/kontak.php.'
            );
        }
    }

    public function test_tautan_wa_hanya_berisi_angka(): void
    {
        // wa.me menolak "+", spasi, dan tanda hubung.
        foreach ($this->kontakBernomor() as $kunci => $data) {
            $this->assertMatchesRegularExpression('/^[0-9]+$/', $data['wa'],
                "Nomor wa \"{$kunci}\" tidak boleh memuat selain angka");
        }
    }

    /**
     * Nomor cashback sengaja berbeda dari nomor CS: yang menghubunginya adalah
     * mahasiswa yang tidak punya rekening atas nama sendiri, dan urusannya
     * perlu ditangani orang yang memegang pembayaran. Kalau keduanya pernah
     * disamakan tanpa sengaja, pemisahan itu hilang tanpa ada yang sadar.
     */
    public function test_nomor_cashback_terpisah_dari_nomor_cs(): void
    {
        $this->assertNotSame(config('kontak.cs.wa'), config('kontak.cashback.wa'));
    }

    public function test_email_bisnis_valid(): void
    {
        $this->assertNotFalse(filter_var(config('kontak.bisnis.email'), FILTER_VALIDATE_EMAIL));
    }

    /**
     * Mencegah data kontak kembali ditulis langsung di Blade seperti dulu.
     */
    public function test_tidak_ada_data_kontak_yang_hardcoded_di_blade(): void
    {
        $nilai = [
            config('kontak.cs.wa'),
            config('kontak.bisnis.email'),
            config('kontak.alamat.satu_baris'),
        ];

        $berkas = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $pelanggar = [];

        foreach ($berkas as $file) {
            if ($file->isDir() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $isi = file_get_contents($file->getPathname());

            foreach ($nilai as $v) {
                if (str_contains($isi, $v)) {
                    $pelanggar[] = $file->getFilename().' memuat "'.$v.'"';
                }
            }
        }

        $this->assertSame(
            [],
            $pelanggar,
            "Data kontak harus diambil lewat config('kontak.*'), bukan ditulis langsung:\n"
            .implode("\n", $pelanggar)
        );
    }

    /**
     * Nama penanggung jawab tampil di dua tempat: blok Kontak Bisnis dan baris
     * copyright di footer. Keduanya mengambil dari config, jadi tidak boleh
     * ada yang tertinggal saat namanya diperbaiki.
     */
    public function test_nama_bisnis_sama_di_footer_dan_halaman_tentang(): void
    {
        $nama = config('kontak.bisnis.nama');

        $this->assertSame('Dianto Adwoko Sudarwono', $nama);

        // Footer ada di setiap halaman publik.
        foreach (['/', '/faq', '/tentang-kode-referral'] as $url) {
            $this->get($url)->assertStatus(200)->assertSee($nama);
        }

        // Diperiksa per tempat, bukan dengan menghitung kemunculan. Hitungan
        // persis sempat memecah tes ini begitu disclaimer footer ikut menyebut
        // namanya — padahal penambahan itu memang disengaja.
        $html = $this->get('/about')->assertStatus(200)->getContent();

        preg_match('#<p[^>]*data-footer-hak[^>]*>(.*?)</p>#s', $html, $hak);
        $this->assertStringContainsString($nama, $hak[1] ?? '', 'Nama tidak ada di baris copyright');

        preg_match('#fa-user-tie.*?<br>#s', $html, $kontak);
        $this->assertStringContainsString($nama, $kontak[0] ?? '', 'Nama tidak ada di blok Kontak Bisnis');
    }

    /** Singkatan lama tidak boleh tertinggal di berkas mana pun. */
    public function test_nama_bisnis_tidak_lagi_disingkat(): void
    {
        foreach (['/', '/about'] as $url) {
            $this->get($url)->assertDontSee('Dianto Adwoko S.');
        }
    }

    public function test_baris_copyright_footer_lengkap(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        // Dikaitkan ke data-footer-hak, bukan ke nama kelas, supaya penataan
        // ulang tampilan tidak mematahkan tes isinya.
        preg_match('#<p[^>]*data-footer-hak[^>]*>(.*?)</p>#s', $html, $cocok);

        $this->assertNotEmpty($cocok, 'Baris copyright tidak ditemukan di footer.');

        $teks = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cocok[0]))));

        $this->assertStringContainsString(date('Y'), $teks, 'Tahun harus tahun berjalan');
        $this->assertStringContainsString('UNSIA Story oleh '.config('kontak.bisnis.nama'), $teks);
        $this->assertStringContainsString('Mitra Pemasaran Resmi', $teks);

        // Tanda kurung pernah tertulis tanpa penutup.
        $this->assertSame(
            substr_count($teks, '('),
            substr_count($teks, ')'),
            "Tanda kurung di baris copyright tidak seimbang: $teks"
        );
    }

    public function test_halaman_tentang_menampilkan_kedua_kontak(): void
    {
        $this->get('/about')
            ->assertStatus(200)
            ->assertSee(config('kontak.bisnis.nama'))
            ->assertSee(config('kontak.bisnis.email'))
            ->assertSee(config('kontak.bisnis.telepon'))
            ->assertSee(config('kontak.cs.nama'))
            ->assertSee(config('kontak.cs.telepon'))
            ->assertSee('wa.me/'.config('kontak.cs.wa'));
    }

    public function test_data_kontak_lama_sudah_tidak_muncul(): void
    {
        $lama = [
            'unsia.story@gmail.com',
            'Monumen Pancasila',
            'Lubang Buaya',
            '13810',
            '0813-3333-1686',
        ];

        foreach (['/', '/about', '/faq', '/tentang-kode-referral'] as $url) {
            $response = $this->get($url)->assertStatus(200);

            foreach ($lama as $jejak) {
                $response->assertDontSee($jejak);
            }
        }
    }
}

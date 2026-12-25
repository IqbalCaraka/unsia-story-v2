<?php

namespace Tests\Feature;

use App\Support\Pendaftaran;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    /**
     * Nilainya dibaca dari config, tidak disalin ke sini.
     *
     * Semula tertulis tetap "Gelombang 1 Jalur Reguler" dan "13 - 26 November
     * 2026", sehingga tes ini pecah setiap kali gelombangnya berganti —
     * padahal berganti gelombang adalah hal yang normal terjadi, bukan
     * kerusakan. Bentuk penulisan tanggalnya sendiri sudah diuji tersendiri di
     * bawah, dengan config-nya disetel di dalam tes.
     */
    public function test_beranda_menampilkan_info_pendaftaran(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee(Pendaftaran::nama())
            ->assertSee(Pendaftaran::rentangTanggal())
            ->assertSee(Pendaftaran::biayaRupiah())
            ->assertSee('pmb.unsia.ac.id')
            ->assertSee('unsia.my.id');
    }

    /**
     * Periode yang tersetel harus masuk akal: tanggal mulai tidak boleh
     * melewati tanggal selesai. Terbalik sedikit saja, seluruh situs langsung
     * mengaku "Pendaftaran Ditutup" tanpa ada galat apa pun yang menandainya.
     */
    public function test_periode_pendaftaran_yang_tersetel_masuk_akal(): void
    {
        $this->assertTrue(
            Pendaftaran::mulai()->lte(Pendaftaran::selesai()),
            'Tanggal mulai pendaftaran melewati tanggal selesainya'
        );
    }

    public function test_beranda_menyebut_kode_referal_dan_nilainya(): void
    {
        $this->get('/')
            ->assertSee('Rp600.000')
            ->assertSee('potongan UKT dari UNSIA')
            ->assertSee('cashback dari UNSIA Story')
            ->assertSee(route('referral'));
    }

    /**
     * Gelombang dan tanggalnya pernah ditulis terpisah di beranda dan FAQ,
     * sehingga FAQ tertinggal menyebut gelombang yang sudah lewat. Keduanya
     * kini membaca config/pendaftaran.php, jadi harus selalu sama.
     */
    public function test_beranda_dan_faq_menyebut_periode_yang_sama(): void
    {
        foreach (['/', '/faq'] as $url) {
            $this->get($url)
                ->assertStatus(200)
                ->assertSee(Pendaftaran::nama())
                ->assertSee(Pendaftaran::rentangTanggal())
                ->assertSee(Pendaftaran::biayaRupiah());
        }
    }

    public function test_gelombang_lama_tidak_muncul_lagi(): void
    {
        foreach (['/', '/faq'] as $url) {
            $this->get($url)
                ->assertDontSee('Gelombang 10')
                ->assertDontSee('September 2026');
        }
    }

    public function test_rentang_tanggal_tidak_mengulang_bulan_dalam_satu_bulan(): void
    {
        config(['pendaftaran.mulai' => '2026-11-13', 'pendaftaran.selesai' => '2026-11-26']);

        $this->assertSame('13 - 26 November 2026', Pendaftaran::rentangTanggal());
    }

    public function test_rentang_tanggal_menyebut_dua_bulan_saat_melewati_pergantian_bulan(): void
    {
        config(['pendaftaran.mulai' => '2026-11-28', 'pendaftaran.selesai' => '2026-12-03']);

        $this->assertSame('28 November - 3 Desember 2026', Pendaftaran::rentangTanggal());
    }

    public function test_rentang_tanggal_menyebut_dua_tahun_saat_melewati_tahun_baru(): void
    {
        config(['pendaftaran.mulai' => '2026-12-28', 'pendaftaran.selesai' => '2027-01-05']);

        $this->assertSame('28 Desember 2026 - 5 Januari 2027', Pendaftaran::rentangTanggal());
    }

    /**
     * Status dihitung dari tanggal, bukan ditulis tangan, supaya banner tidak
     * terus mengaku "dibuka" setelah periodenya lewat.
     */
    public function test_status_mengikuti_tanggal(): void
    {
        config(['pendaftaran.mulai' => '2026-11-13', 'pendaftaran.selesai' => '2026-11-26']);

        $kasus = [
            '2026-11-12 23:59' => 'Segera Dibuka',
            '2026-11-13 00:01' => 'Pendaftaran Dibuka',
            '2026-11-20 12:00' => 'Pendaftaran Dibuka',
            // Hari terakhir harus masih terhitung buka sampai tengah malam.
            '2026-11-26 23:59' => 'Pendaftaran Dibuka',
            '2026-11-27 00:01' => 'Pendaftaran Ditutup',
        ];

        foreach ($kasus as $waktu => $harapan) {
            Carbon::setTestNow(Carbon::parse($waktu, Pendaftaran::ZONA));

            $this->assertSame($harapan, Pendaftaran::statusLabel(), "Pada $waktu");
        }

        Carbon::setTestNow();
    }

    /**
     * Tanggalnya DIHITUNG dari periode yang sedang berlaku, bukan ditulis
     * tangan.
     *
     * Versi pertama tes ini memakai '2026-12-25' — sehari sesudah gelombang
     * yang berlaku saat itu berakhir. Begitu gelombang berikutnya dibuka dan
     * justru MULAI pada tanggal itu, tesnya gagal dan tampak seperti kerusakan
     * pada bannernya, padahal yang usang adalah tesnya sendiri. Tes yang harus
     * disunting setiap kali gelombang berganti akan dilewati orang, bukan
     * diperbaiki.
     */
    public function test_banner_tidak_mengaku_dibuka_setelah_periode_lewat(): void
    {
        Carbon::setTestNow(Pendaftaran::selesai()->addDay());

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Pendaftaran Ditutup')
            ->assertDontSee('Pendaftaran Dibuka');

        Carbon::setTestNow();
    }

    /**
     * Poster pendaftaran sedang disembunyikan karena ada info di dalamnya yang
     * sedang diperbaiki. Berkasnya masih di repositori, jadi mudah tanpa
     * sengaja terpasang kembali sebelum perbaikannya selesai.
     */
    /**
     * Blok UKT di beranda harus menguraikan dari mana tiap rupiah berasal.
     * Angka total saja pernah membuat cashback terbaca seolah dari UNSIA,
     * padahal yang membayarnya UNSIA Story.
     */
    public function test_blok_ukt_menguraikan_asal_tiap_manfaat(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('total manfaat')
            ->assertSeeInOrder(['Rp500.000', 'potongan UKT dari', 'UNSIA'], false)
            ->assertSeeInOrder(['Rp100.000', 'cashback dari', 'UNSIA Story'], false);
    }

    public function test_blok_ukt_menyebut_benefit_non_tunai(): void
    {
        // Benefit bantuan biaya pendidikan sengaja tidak diuji di sini: ia
        // disembunyikan bersama seluruh konten Bantuan Pendanaan. Yang menjaga
        // agar ia tidak kembali muncul ada di ReferralTest.
        $this->get('/')
            ->assertSee('Pendampingan grup di awal kuliah')
            ->assertSee('Webinar gratis')
            ->assertSee(route('referral'));
    }

    /**
     * Poster lama Poster-pendaftaran-UNSIA.png tetap tidak dipakai.
     *
     * Berkasnya sengaja tidak dihapus, jadi ia bisa kembali muncul hanya
     * karena seseorang menyalin baris dari riwayat. Isinya memuat info yang
     * sudah tidak berlaku.
     *
     * Bagian yang dulu diisi maskot kini memuat poster PMB — itu diuji di
     * PosterBerandaTest, dan nama berkas maskotnya tidak lagi disebut di sini
     * supaya tes ini tidak ikut pecah tiap kali formatnya berubah.
     */
    public function test_poster_lama_tidak_dipakai(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Poster-pendaftaran', false);
    }
}

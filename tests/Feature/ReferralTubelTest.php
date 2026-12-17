<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman kode referral khusus ASN, TNI, dan Polri.
 *
 * Audiens ini berbeda dari pendaftar umum: ijazahnya akan diperiksa negara
 * saat kenaikan pangkat. Karena itu halamannya harus jelas soal batas
 * kewenangan — siapa yang menilai konversi, dan siapa yang memberi izin
 * belajar. Klaim yang melampaui itu justru membuat mereka mundur.
 */
class ReferralTubelTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_bisa_dibuka(): void
    {
        $this->get('/kode-referral-unsia-tubel')->assertStatus(200);
    }

    public function test_memuat_kodenya(): void
    {
        $this->get('/kode-referral-unsia-tubel')
            ->assertStatus(200)
            ->assertSee('unsia.tubel');
    }

    public function test_memuat_ketujuh_manfaatnya(): void
    {
        $halaman = $this->get('/kode-referral-unsia-tubel')->assertStatus(200);

        foreach ([
            'Bantuan Pendidikan',
            'Potongan UKT',
            'Cashback',
            'Pemetaan SKS',
            'Administrasi Perizinan',
            'Pendampingan Grup Semester 1',
            'Workshop Asah Skill',
        ] as $manfaat) {
            $halaman->assertSee($manfaat, false);
        }
    }

    /**
     * Pembayar kedua manfaat tunai itu berbeda, dan halaman ini harus
     * menyebutkannya terpisah.
     *
     * Potongan UKT berasal dari kampus; hanya cashback yang dari UNSIA Story.
     * Menyapu keduanya jadi satu angka "potongan dari kami" adalah klaim yang
     * tidak benar — dan config/referral.php sendiri mencatat alasan kenapa
     * keduanya tidak boleh digabung.
     */
    public function test_membedakan_pemberi_potongan_dan_pemberi_cashback(): void
    {
        $html = $this->get('/kode-referral-unsia-tubel')->assertStatus(200)->getContent();
        $teks = preg_replace('/\s+/', ' ', strip_tags($html));

        $this->assertMatchesRegularExpression(
            '/Potongan langsung dari UNSIA(?! Story)/i',
            $teks,
            'Potongan UKT harus disebut berasal dari UNSIA, bukan UNSIA Story'
        );

        $this->assertMatchesRegularExpression(
            '/Dana kembali dari UNSIA Story/i',
            $teks,
            'Cashback harus disebut berasal dari UNSIA Story'
        );
    }

    public function test_bantuan_pendidikan_jadi_manfaat_pertama(): void
    {
        $html = $this->get('/kode-referral-unsia-tubel')->assertStatus(200)->getContent();

        $bantuan = strpos($html, 'Bantuan Pendidikan');
        $sks = strpos($html, 'Pemetaan SKS');

        $this->assertNotFalse($bantuan, 'Manfaat Bantuan Pendidikan tidak ada');
        $this->assertNotFalse($sks, 'Manfaat Pemetaan SKS tidak ada');
        $this->assertLessThan($sks, $bantuan, 'Bantuan Pendidikan harus di urutan pertama');
    }

    /**
     * Tugas belajar dan izin belajar adalah dua status yang berbeda, dan
     * sebagian besar ASN yang kuliah sebenarnya berstatus izin belajar.
     * Menyebut salah satunya saja membuat separuh audiens mengira halaman ini
     * bukan untuk mereka.
     */
    public function test_menyebut_tugas_belajar_maupun_izin_belajar(): void
    {
        $this->get('/kode-referral-unsia-tubel')
            ->assertStatus(200)
            ->assertSee('Tugas Belajar', false)
            ->assertSee('Izin Belajar', false);
    }

    /**
     * Batas kewenangan harus tersurat. Tanpa ini, pendampingan pemetaan SKS
     * mudah terbaca sebagai jaminan jumlah SKS yang diakui — padahal itu
     * keputusan kampus, bukan milik kami untuk dijanjikan.
     */
    public function test_menegaskan_penetapan_konversi_kewenangan_kampus(): void
    {
        $this->get('/kode-referral-unsia-tubel')
            ->assertStatus(200)
            ->assertSee('kewenangan kampus', false);
    }

    /**
     * Kode ini hanya berlaku di jalur Alih Jenjang dan Transfer.
     *
     * Batas kelayakan, bukan keterangan tambahan: ASN lulusan SMA yang
     * mendaftar lewat jalur Reguler baru tahu kodenya tidak terpakai SETELAH
     * membayar UKT, dan kode tidak bisa diproses mundur. Nama jalurnya mengikuti
     * penulisan resmi portal PMB, yang juga dipakai config/pendaftaran.php —
     * "Alih Jenjang dan Transfer" adalah satu jalur, bukan dua.
     */
    public function test_menyebut_jalurnya_alih_jenjang_dan_transfer(): void
    {
        $this->get('/kode-referral-unsia-tubel')
            ->assertStatus(200)
            ->assertSee('Alih Jenjang dan Transfer', false);
    }

    public function test_menegaskan_bukan_jalur_reguler(): void
    {
        $html = $this->get('/kode-referral-unsia-tubel')->assertStatus(200)->getContent();
        $teks = preg_replace('/\s+/', ' ', strip_tags($html));

        $this->assertMatchesRegularExpression(
            '/bukan jalur Reguler/i',
            $teks,
            'Halaman harus menyatakan kode ini tidak berlaku di jalur Reguler'
        );
    }

    /**
     * Langkah pendaftaran tidak boleh menyodorkan Reguler sebagai pilihan.
     *
     * Pernah berbunyi "pilih jalur sesuai kondisi Anda — Reguler, Alih Jenjang,
     * atau Transfer", yang bertentangan dengan syarat di layar pertama halaman
     * yang sama. Polanya dicari, bukan kalimat persisnya, supaya penulisan ulang
     * yang kembali menawarkan Reguler ikut tertangkap.
     */
    public function test_tidak_menawarkan_jalur_reguler_sebagai_pilihan(): void
    {
        $html = $this->get('/kode-referral-unsia-tubel')->assertStatus(200)->getContent();
        $teks = preg_replace('/\s+/', ' ', strip_tags($html));

        $this->assertDoesNotMatchRegularExpression(
            '/pilih jalur[^.]*Reguler/i',
            $teks,
            'Jalur Reguler tidak boleh ditawarkan sebagai pilihan di halaman ini'
        );
    }

    /**
     * Yang tidak memenuhi syarat harus diberi jalan keluar, bukan sekadar
     * ditolak. Aparatur lulusan SMA tetap berhak atas manfaat tunai yang sama
     * lewat kode umum, dan halaman ini mengarahkannya ke sana.
     */
    public function test_mengarahkan_pendaftar_reguler_ke_kode_umum(): void
    {
        $this->get('/kode-referral-unsia-tubel')
            ->assertStatus(200)
            ->assertSee(\App\Support\Referral::kode(), false)
            ->assertSee(route('referral'), false);
    }

    /** Memakai kode ini tidak memberi status kepegawaian apa pun. */
    public function test_menegaskan_tidak_mengubah_status_kepegawaian(): void
    {
        $this->get('/kode-referral-unsia-tubel')
            ->assertStatus(200)
            ->assertSee('tidak mengubah status kepegawaian', false);
    }

    public function test_tidak_mengaku_berkedudukan_resmi(): void
    {
        $html = $this->get('/kode-referral-unsia-tubel')->assertStatus(200)->getContent();

        foreach (['mitra pemasaran resmi', 'platform digital resmi'] as $klaim) {
            $this->assertStringNotContainsStringIgnoringCase($klaim, $html);
        }
    }

    /**
     * Tertaut dari navbar, di menu desktop MAUPUN seluler.
     *
     * Dihitung kemunculannya, bukan sekadar "ada". Navbar menyimpan dua daftar
     * terpisah, dan asersi yang cuma mencari satu kecocokan akan tetap hijau
     * walau salah satu daftarnya kehilangan menu itu — persis yang pernah
     * terjadi pada menu Minta Dihubungi.
     */
    public function test_tertaut_dari_navbar_desktop_dan_seluler(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $this->assertGreaterThanOrEqual(
            2,
            substr_count($html, route('referral.tubel')),
            'Tautan halaman tubel harus ada di menu desktop dan menu seluler'
        );

        $this->assertStringContainsString(
            'Tentang Kode Referral ASN/TNI/Polri',
            $html,
            'Judul menunya tidak sesuai'
        );
    }

    public function test_terdaftar_di_sitemap(): void
    {
        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('/kode-referral-unsia-tubel', false);
    }
}

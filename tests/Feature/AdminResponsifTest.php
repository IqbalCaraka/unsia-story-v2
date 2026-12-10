<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Panel admin dipakai dari ponsel juga.
 *
 * Tabelnya dulu hanya dibungkus .table-responsive, yang membuatnya digeser ke
 * samping. Di layar sempit itu berarti kolom Aksi — satu-satunya kolom yang
 * benar-benar perlu disentuh — berada di luar layar, dan pengguna harus
 * menggeser mendatar sambil menjaga agar tidak kehilangan barisnya.
 *
 * Perilaku tampilannya sendiri ditentukan CSS dan tidak terjangkau tes ini.
 * Yang dijaga di sini adalah sambungannya: tiap tabel memakai kelas yang
 * dibaca CSS itu, dan aturannya benar-benar terkirim ke peramban. Kalau
 * salah satu putus, tabelnya diam-diam kembali melebar tanpa ada yang tahu.
 */
class AdminResponsifTest extends TestCase
{
    use RefreshDatabase;

    /** Halaman admin yang menampilkan tabel. */
    private const HALAMAN_BERTABEL = [
        'admin.bantuan.index',
        'admin.blog.index',
        'admin.callback.index',
        'admin.cashback.index',
        'admin.downline.index',
        'admin.downline.calon',
        'admin.pengajuan-nim.index',
        'admin.skema-downline.index',
        'admin.tahun-ajar.index',
        'admin.users.index',
    ];

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'superadmin',
            'email' => 'admin@unsia.my.id',
        ]);
    }

    public function test_setiap_tabel_admin_memakai_tata_letak_kartu(): void
    {
        $admin = $this->admin();

        foreach (self::HALAMAN_BERTABEL as $rute) {
            $html = $this->actingAs($admin)
                ->get(route($rute))
                ->assertStatus(200)
                ->getContent();

            // Diperiksa pada tag <table>-nya, bukan sekadar ada di halaman:
            // kelasnya bisa saja tersisa di komentar setelah tabelnya diubah.
            preg_match_all('#<table[^>]*>#', $html, $tabel);

            $this->assertNotEmpty($tabel[0], "Halaman {$rute} tidak punya tabel");

            foreach ($tabel[0] as $tag) {
                $this->assertStringContainsString('tabel-kartu', $tag,
                    "Tabel di {$rute} belum memakai tata letak kartu untuk layar sempit");
            }
        }
    }

    /**
     * Kolom aksi ditandai terpisah: di tata letak kartu ia perlu diberi jarak
     * dan tombolnya dilebarkan, sebab sasaran sentuh sekecil ikon silang sulit
     * dikenai dengan jempol.
     */
    public function test_kolom_aksi_ditandai_di_setiap_tabel(): void
    {
        $admin = $this->admin();

        foreach (self::HALAMAN_BERTABEL as $rute) {
            $this->actingAs($admin)
                ->get(route($rute))
                ->assertStatus(200)
                ->assertSee('sel-aksi', false);
        }
    }

    /**
     * Aturan CSS-nya tinggal di layout bersama. Tanpa ini semua kelas di atas
     * hanya nama tanpa akibat.
     */
    public function test_aturan_css_tata_letak_kartu_ikut_terkirim(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->getContent();

        foreach ([
            '.tabel-kartu thead',
            '.tabel-kartu tbody td[data-label]::before',
            '.tabel-kartu tbody td.sel-aksi',
            '@media (max-width: 991.98px)',
        ] as $aturan) {
            $this->assertStringContainsString($aturan, $html,
                "Aturan CSS \"{$aturan}\" tidak terkirim ke peramban");
        }
    }

    /**
     * Isian penyaring dulu dipatok 190px dan 200px, yang memaksa barisnya
     * melebihi layar ponsel sehingga seluruh halaman ikut bisa digeser
     * mendatar — persis keluhan yang membuat halaman ini sulit dipakai.
     */
    public function test_penyaring_cashback_tidak_memakai_lebar_tetap(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<form method="GET"[^>]*>.*?</form>#s', $html, $formulir);

        $this->assertNotEmpty($formulir, 'Formulir penyaring tidak ditemukan');

        $this->assertDoesNotMatchRegularExpression(
            '/style="width:\s*\d+px/',
            $formulir[0],
            'Isian penyaring tidak boleh memakai lebar tetap'
        );
    }

    /** Ringkasannya dua kolom di ponsel, bukan empat kartu bertumpuk. */
    public function test_ringkasan_cashback_dua_kolom_di_layar_sempit(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertSee('col-6 col-md-3', false)
            ->assertDontSee('"col-md-3"', false);
    }
}

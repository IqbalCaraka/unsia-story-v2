<?php

namespace Tests\Feature;

use App\Models\Downline;
use App\Models\SkemaDownline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemantauan downline oleh superadmin: performa mitra dan daftar calon mereka.
 */
class DownlinePerformaTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'email' => 'super@unsia.my.id']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'admin@unsia.my.id']);
    }

    private function downlineDengan(string $nama, string $email, int $tarif, array $status): Downline
    {
        $skema = SkemaDownline::firstWhere('uang_pendapatan', $tarif) ?? SkemaDownline::create([
            'nama' => "Skema $tarif",
            'uang_pendapatan' => $tarif,
            'aktif' => true,
        ]);

        $user = User::factory()->create(['role' => 'downline', 'nama' => $nama, 'email' => $email]);
        $dl = Downline::buatUntuk($user, 'aktif', $skema->id);

        foreach ($status as $i => $s) {
            $dl->calonMahasiswa()->create([
                'kode_downline' => $dl->kode_downline,
                'nama' => "Calon $nama $i",
                'no_hp' => '08'.$dl->id.'0000000'.$i,
                'status' => $s,
            ]);
        }

        return $dl;
    }

    // ---------- Wewenang ----------

    /**
     * Admin dipulangkan ke dashboard, bukan dibuntukan dengan 403 — mengikuti
     * perilaku SuperadminAuth yang sudah dipakai manajemen pengguna.
     */
    public function test_admin_biasa_tidak_boleh_melihat_performa(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.downline.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    /** Daftar calon memuat nama dan nomor orang, jadi ikut dibatasi. */
    public function test_admin_biasa_tidak_boleh_melihat_daftar_calon(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.downline.calon'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_downline_tidak_boleh_melihat_halaman_pemantauan(): void
    {
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        Downline::buatUntuk($user);

        $this->actingAs($user)
            ->get(route('admin.downline.index'))
            ->assertRedirect(route('profil.edit'));
    }

    // ---------- Isi halaman performa ----------

    public function test_performa_menampilkan_jumlah_dan_uang_tiap_downline(): void
    {
        // 3 calon, 2 di antaranya mendaftar, tarif Rp50.000
        $this->downlineDengan('Mitra Satu', 'satu@contoh.id', 50000, ['baru', 'mendaftar', 'mendaftar']);

        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.downline.index'))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('Mitra Satu', $html);

        // Potensi 3 x 50.000 = 150.000, terkonfirmasi 2 x 50.000 = 100.000.
        // Keduanya diperiksa supaya tidak lolos hanya karena salah satunya ada.
        $this->assertStringContainsString('Rp 150.000', $html, 'Potensi tidak tampil');
        $this->assertStringContainsString('Rp 100.000', $html, 'Pendapatan terkonfirmasi tidak tampil');
    }

    public function test_ringkasan_menjumlah_seluruh_downline(): void
    {
        $this->downlineDengan('Mitra Satu', 'satu@contoh.id', 50000, ['baru', 'mendaftar']);
        $this->downlineDengan('Mitra Dua', 'dua@contoh.id', 50000, ['mendaftar', 'batal', 'baru']);

        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.downline.index'))
            ->assertStatus(200)
            ->getContent();

        // 5 calon seluruhnya, 2 di antaranya mendaftar.
        $this->assertMatchesRegularExpression(
            '/Total calon didata.*?>\s*5\s*</s',
            $html,
            'Total calon tidak terhitung benar'
        );
        $this->assertMatchesRegularExpression(
            '/Jadi mendaftar.*?>\s*2\s*</s',
            $html,
            'Jumlah yang mendaftar tidak terhitung benar'
        );
    }

    public function test_downline_tanpa_skema_ditandai(): void
    {
        $user = User::factory()->create(['role' => 'downline', 'nama' => 'Tanpa Skema', 'email' => 'ts@contoh.id']);
        Downline::buatUntuk($user);

        $this->actingAs($this->superadmin())
            ->get(route('admin.downline.index'))
            ->assertStatus(200)
            ->assertSee('Belum berskema');
    }

    public function test_saringan_skema_menyisakan_yang_cocok_saja(): void
    {
        $this->downlineDengan('Mitra Murah', 'murah@contoh.id', 50000, ['baru']);
        $this->downlineDengan('Mitra Mahal', 'mahal@contoh.id', 100000, ['baru']);

        $skemaMahal = SkemaDownline::firstWhere('uang_pendapatan', 100000);

        $this->actingAs($this->superadmin())
            ->get(route('admin.downline.index', ['skema_id' => $skemaMahal->id]))
            ->assertStatus(200)
            ->assertSee('Mitra Mahal')
            ->assertDontSee('Mitra Murah');
    }

    // ---------- Daftar calon lintas downline ----------

    public function test_superadmin_melihat_calon_dari_semua_downline(): void
    {
        $this->downlineDengan('Mitra Satu', 'satu@contoh.id', 50000, ['baru']);
        $this->downlineDengan('Mitra Dua', 'dua@contoh.id', 50000, ['baru']);

        $this->actingAs($this->superadmin())
            ->get(route('admin.downline.calon'))
            ->assertStatus(200)
            ->assertSee('Calon Mitra Satu 0')
            ->assertSee('Calon Mitra Dua 0');
    }

    public function test_daftar_calon_bisa_disaring_per_downline(): void
    {
        $satu = $this->downlineDengan('Mitra Satu', 'satu@contoh.id', 50000, ['baru']);
        $this->downlineDengan('Mitra Dua', 'dua@contoh.id', 50000, ['baru']);

        $this->actingAs($this->superadmin())
            ->get(route('admin.downline.calon', ['downline_id' => $satu->id]))
            ->assertStatus(200)
            ->assertSee('Calon Mitra Satu 0')
            ->assertDontSee('Calon Mitra Dua 0');
    }

    public function test_daftar_calon_bisa_disaring_per_status(): void
    {
        $this->downlineDengan('Mitra Satu', 'satu@contoh.id', 50000, ['baru', 'mendaftar']);

        $this->actingAs($this->superadmin())
            ->get(route('admin.downline.calon', ['status' => 'mendaftar']))
            ->assertStatus(200)
            ->assertSee('Calon Mitra Satu 1')
            ->assertDontSee('Calon Mitra Satu 0');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Downline;
use App\Models\SkemaDownline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Skema downline: jenis kemitraan dan besar pendapatan per mahasiswa.
 *
 * Nominal di sini adalah uang yang dijanjikan ke mitra, jadi yang dijaga bukan
 * hanya "tersimpan atau tidak", melainkan juga siapa yang boleh menyentuhnya
 * dan apa yang terjadi pada skema yang sudah terlanjur dipakai.
 */
class SkemaDownlineTest extends TestCase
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

    private function data(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Reguler',
            'deskripsi' => 'Mitra perorangan.',
            'uang_pendapatan' => 50000,
            'aktif' => 1,
        ], $ganti);
    }

    // ---------- Wewenang ----------

    /**
     * Admin dipulangkan ke dashboard, bukan dibuntukan dengan 403 — mengikuti
     * perilaku SuperadminAuth yang sudah dipakai manajemen pengguna.
     */
    public function test_admin_biasa_tidak_boleh_membuka_skema(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.skema-downline.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_admin_biasa_tidak_boleh_membuat_skema(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.skema-downline.store'), $this->data())
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    public function test_superadmin_boleh_membuka(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.skema-downline.index'))
            ->assertStatus(200);
    }

    // ---------- Menyimpan ----------

    public function test_skema_tersimpan(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data())
            ->assertRedirect(route('admin.skema-downline.index'))
            ->assertSessionHasNoErrors();

        $skema = SkemaDownline::firstOrFail();

        $this->assertSame('Reguler', $skema->nama);
        $this->assertSame(50000, $skema->uang_pendapatan);
        $this->assertTrue($skema->aktif);
    }

    public function test_nama_tidak_boleh_kembar(): void
    {
        SkemaDownline::create($this->data());

        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data())
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('skema_downlines', 1);
    }

    public function test_nominal_kelewat_besar_ditolak(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data(['uang_pendapatan' => 5000000000]))
            ->assertSessionHasErrors('uang_pendapatan');

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    /**
     * Checkbox yang tidak dicentang tidak ikut terkirim sama sekali. Kalau
     * ketiadaannya diartikan "biarkan seperti semula", skema tidak akan pernah
     * bisa dinonaktifkan lewat form.
     */
    public function test_tanpa_centang_aktif_skema_jadi_nonaktif(): void
    {
        $skema = SkemaDownline::create($this->data());

        $this->actingAs($this->superadmin())
            ->put(route('admin.skema-downline.update', $skema), [
                'nama' => 'Reguler',
                'uang_pendapatan' => 50000,
                // 'aktif' sengaja tidak dikirim
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse($skema->fresh()->aktif);
    }

    // ---------- Menghapus ----------

    public function test_skema_yang_belum_dipakai_boleh_dihapus(): void
    {
        $skema = SkemaDownline::create($this->data());

        $this->actingAs($this->superadmin())
            ->delete(route('admin.skema-downline.destroy', $skema))
            ->assertRedirect(route('admin.skema-downline.index'));

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    /**
     * Skema yang masih dipakai tidak boleh dihapus.
     *
     * Kalau dihapus, kolom skema di baris downline-nya ikut dikosongkan dan
     * tarif mereka diam-diam jatuh ke nol — tanpa ada yang memberi tahu.
     */
    public function test_skema_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $skema = SkemaDownline::create($this->data());
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        Downline::buatUntuk($user, 'aktif', $skema->id);

        $this->actingAs($this->superadmin())
            ->delete(route('admin.skema-downline.destroy', $skema))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('skema_downlines', 1);

        // Yang paling penting: tarif downline-nya tidak berubah diam-diam.
        $this->assertSame(50000, $user->fresh()->downline->tarif());
    }

    // ---------- Tarif ----------

    public function test_downline_tanpa_skema_bertarif_nol(): void
    {
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        $dl = Downline::buatUntuk($user);

        $this->assertSame(0, $dl->tarif());
        $this->assertSame(0, $dl->potensiPendapatan());
    }

    public function test_mengubah_nominal_skema_mengubah_tarif_downlinenya(): void
    {
        $skema = SkemaDownline::create($this->data());
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        $dl = Downline::buatUntuk($user, 'aktif', $skema->id);

        $this->assertSame(50000, $dl->tarif());

        $this->actingAs($this->superadmin())
            ->put(route('admin.skema-downline.update', $skema), [
                'nama' => 'Reguler',
                'uang_pendapatan' => 75000,
                'aktif' => 1,
            ])
            ->assertSessionHasNoErrors();

        $dl->refresh();
        $dl->unsetRelation('skema');

        $this->assertSame(75000, $dl->tarif());
    }
}

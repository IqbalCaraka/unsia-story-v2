<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Status permintaan callback harus bisa dibatalkan.
 *
 * Tombol centang "sudah dihubungi" mudah salah klik, dan sebelumnya tidak ada
 * jalan pulang: sekali ditandai, statusnya terkunci di 'contacted'. Satu-satunya
 * cara membatalkan adalah menghapus barisnya — yang sekaligus membuang nama dan
 * nomor pengunjung yang sebenarnya belum dihubungi.
 */
class CallbackStatusTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    private function permintaan(string $status): CallbackRequest
    {
        return CallbackRequest::create([
            'nama' => 'Budi Santoso',
            'kontak' => '081234567890',
            'waktu_hubungi' => '10:00 - 12:00',
            'status' => $status,
        ]);
    }

    // ---------- Tombolnya ada di baris yang tepat ----------

    public function test_baris_contacted_menampilkan_tombol_pembatal(): void
    {
        $cb = $this->permintaan('contacted');

        // Tab harus disebut: tanpa parameter, panel ini membuka tab "Belum
        // ditindaklanjuti" dan baris berstatus contacted tidak ada di sana.
        $html = $this->actingAs($this->admin())
            ->get(route('admin.callback.index', ['status' => 'contacted']))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString(
            route('admin.callback.pending', $cb->id),
            $html,
            'Baris yang sudah ditandai tidak punya tombol untuk membatalkan tanda.'
        );
    }

    public function test_baris_pending_tidak_menampilkan_tombol_pembatal(): void
    {
        $cb = $this->permintaan('pending');

        $html = $this->actingAs($this->admin())
            ->get(route('admin.callback.index'))
            ->assertStatus(200)
            ->getContent();

        // Yang pending belum perlu dibatalkan; yang dibutuhkan justru tombol centang.
        $this->assertStringNotContainsString(
            route('admin.callback.pending', $cb->id),
            $html,
            'Baris pending seharusnya belum punya tombol pembatal.'
        );
        $this->assertStringContainsString(
            route('admin.callback.contacted', $cb->id),
            $html,
            'Baris pending kehilangan tombol "tandai sudah dihubungi".'
        );
    }

    // ---------- Perubahan statusnya ----------

    public function test_tanda_bisa_dibatalkan_kembali_ke_pending(): void
    {
        $cb = $this->permintaan('contacted');

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.pending', $cb->id))
            ->assertRedirect(route('admin.callback.index'));

        $this->assertSame('pending', $cb->fresh()->status);
    }

    public function test_menandai_sudah_dihubungi_masih_bekerja(): void
    {
        $cb = $this->permintaan('pending');

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.contacted', $cb->id))
            ->assertRedirect(route('admin.callback.index'));

        $this->assertSame('contacted', $cb->fresh()->status);
    }

    public function test_bisa_ditandai_lalu_dibatalkan_lalu_ditandai_lagi(): void
    {
        $cb = $this->permintaan('pending');
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.callback.contacted', $cb->id));
        $this->assertSame('contacted', $cb->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.callback.pending', $cb->id));
        $this->assertSame('pending', $cb->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.callback.contacted', $cb->id));
        $this->assertSame('contacted', $cb->fresh()->status);
    }

    // ---------- Tidak terbuka untuk tamu ----------

    public function test_tamu_tidak_bisa_membatalkan_tanda(): void
    {
        $cb = $this->permintaan('contacted');

        $this->patch(route('admin.callback.pending', $cb->id))
            ->assertRedirect(route('login'));

        $this->assertSame('contacted', $cb->fresh()->status);
    }
}

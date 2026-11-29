<?php

namespace Tests\Feature;

use App\Models\PengajuanCashback;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use App\Support\Waktu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Waktu disimpan UTC, dibaca orang Indonesia.
 *
 * Tanpa penerjemahan, pengajuan yang masuk pukul 14:03 WIB tampil sebagai
 * 07:03 — dan justru makin menyesatkan begitu detiknya ikut ditampilkan,
 * sebab angka yang terlihat rinci terasa lebih bisa dipercaya.
 */
class WaktuTest extends TestCase
{
    use RefreshDatabase;

    public function test_waktu_utc_ditampilkan_dalam_zona_setempat(): void
    {
        // 07:03:27 UTC = 14:03:27 WIB.
        $utc = Carbon::parse('2026-11-29 07:03:27', 'UTC');

        $this->assertSame('29 Nov 2026 14:03:27 WIB', Waktu::lengkap($utc));
        $this->assertSame('29 Nov 2026 14:03 WIB', Waktu::jam($utc));
    }

    /**
     * Pergantian hari adalah kasus yang paling mudah salah: tanpa penerjemahan
     * zona, pengajuan tanggal 1 pukul 00:30 WIB tercatat masih tanggal 30.
     */
    public function test_tanggal_ikut_bergeser_saat_melewati_tengah_malam(): void
    {
        $utc = Carbon::parse('2026-11-30 17:30:00', 'UTC');

        $this->assertSame('01 Des 2026', Waktu::tanggal($utc));
    }

    /** Tanggal saja tidak ambigu, jadi tidak perlu label zona. */
    public function test_tanggal_tanpa_label_zona(): void
    {
        $this->assertStringNotContainsString('WIB', Waktu::tanggal(Carbon::now()));
    }

    /**
     * Waktu kosong jadi tanda pisah, bukan string kosong: sel yang benar-benar
     * kosong terbaca seperti tampilan yang rusak.
     */
    public function test_waktu_kosong_jadi_tanda_pisah(): void
    {
        $this->assertSame('—', Waktu::lengkap(null));
        $this->assertSame('—', Waktu::jam(null));
        $this->assertSame('—', Waktu::tanggal(null));
    }

    /**
     * Penyimpanannya harus tetap UTC. Mengganti config('app.timezone') akan
     * membuat seluruh baris lama terbaca tujuh jam lebih awal daripada
     * kejadian sebenarnya, karena baris-baris itu ditulis sebagai UTC.
     */
    public function test_penyimpanan_tetap_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', config('waktu.zona'));
    }

    // ---------- Tampil di halaman ----------

    private function siapkan(): array
    {
        $periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'ganjil', 'nominal_cashback' => 150000,
        ]);

        $mhs = User::factory()->create([
            'role' => 'mahasiswa', 'nama' => 'Budi', 'nim' => '2200000001', 'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $periode->id,
        ]);

        $pengajuan = PengajuanCashback::create([
            'user_id' => $mhs->id, 'tahun_ajar_id' => $periode->id,
            'metode' => 'bank', 'penyedia' => 'BCA', 'nomor' => '1234567890',
            'atas_nama' => 'Budi', 'jumlah' => 150000, 'status' => 'menunggu',
        ]);

        // created_at dipaksa ke waktu tertentu supaya hasilnya bisa dipastikan.
        $pengajuan->forceFill(['created_at' => Carbon::parse('2026-11-29 07:03:27', 'UTC')])->save();

        return [$mhs, $pengajuan];
    }

    public function test_riwayat_mahasiswa_menampilkan_waktu_sampai_detik(): void
    {
        [$mhs] = $this->siapkan();

        $this->actingAs($mhs)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Diajukan 29 Nov 2026 14:03:27 WIB');
    }

    /**
     * Di panel admin waktu pengajuan sebelumnya tidak ditampilkan sama sekali,
     * padahal itu yang menentukan mana yang harus dikerjakan lebih dulu.
     */
    public function test_panel_admin_menampilkan_waktu_pengajuan(): void
    {
        $this->siapkan();

        $admin = User::factory()->create(['role' => 'superadmin', 'email' => 'a@unsia.my.id']);

        $this->actingAs($admin)
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertSee('Diajukan 29 Nov 2026 14:03:27 WIB');
    }

    /** Jam UTC-nya tidak boleh ikut terlihat di mana pun. */
    public function test_jam_utc_tidak_ditampilkan(): void
    {
        [$mhs] = $this->siapkan();

        $this->actingAs($mhs)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertDontSee('07:03:27');
    }
}

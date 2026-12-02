<?php

namespace Tests\Feature;

use App\Models\PengajuanCashback;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jalur masuk tertentu tidak berhak cashback.
 *
 * Cashback adalah pengembalian sebagian biaya pendaftaran. Penerima beasiswa
 * tidak membayar biaya itu, jadi tidak ada yang bisa dikembalikan.
 *
 * Yang dijaga di sini bukan hanya hilangnya formulir, melainkan penolakan di
 * server: formulir yang disembunyikan tetap bisa dikirim langsung ke alamat
 * store, jadi kalau haknya hanya dijaga tampilan, penjagaannya tidak ada.
 */
class CashbackJalurBeasiswaTest extends TestCase
{
    use RefreshDatabase;

    protected TahunAjar $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'genap', 'nominal_cashback' => 100000,
        ]);
    }

    protected int $urutan = 0;

    protected function mahasiswa(?string $jalur): User
    {
        $this->urutan++;

        return User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => 'Budi Santoso',
            'nim' => '220000000'.$this->urutan,
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $this->periode->id,
            'jalur_masuk' => $jalur,
        ]);
    }

    protected function dataPengajuan(): array
    {
        return [
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
        ];
    }

    /**
     * Daftar jalur tanpa cashback harus berisi jalur yang benar-benar ada.
     * Satu salah ketik di situ membuat aturannya tidak pernah berlaku sama
     * sekali, tanpa galat apa pun yang terlihat.
     */
    public function test_jalur_tanpa_cashback_ada_di_daftar_jalur(): void
    {
        $tanpa = config('pendaftaran.jalur_tanpa_cashback');

        $this->assertNotEmpty($tanpa, 'Daftar jalur tanpa cashback kosong');

        foreach ($tanpa as $jalur) {
            $this->assertContains($jalur, config('pendaftaran.jalur_masuk'),
                "Jalur \"{$jalur}\" tidak ada di config pendaftaran.jalur_masuk");
        }
    }

    public function test_setiap_jalur_tanpa_cashback_ditolak_servernya(): void
    {
        foreach (config('pendaftaran.jalur_tanpa_cashback') as $jalur) {
            $user = $this->mahasiswa($jalur);

            $this->actingAs($user)
                ->post(route('cashback.store'), $this->dataPengajuan())
                ->assertSessionHas('error');

            $this->assertDatabaseMissing('pengajuan_cashback', ['user_id' => $user->id]);
        }
    }

    /** Alasannya disebut, bukan sekadar "tidak boleh". */
    public function test_pesan_penolakan_menyebut_jalurnya(): void
    {
        $this->actingAs($this->mahasiswa('Beasiswa'))
            ->post(route('cashback.store'), $this->dataPengajuan())
            ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'Beasiswa'));
    }

    public function test_formulir_tidak_ditampilkan_untuk_jalur_beasiswa(): void
    {
        $html = $this->actingAs($this->mahasiswa('Beasiswa'))
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('tidak tersedia untuk jalur Beasiswa', false)
            ->getContent();

        $this->assertStringNotContainsString('id="formCashback"', $html,
            'Formulir pengajuan tidak boleh ada di halaman mahasiswa tanpa hak cashback');
    }

    public function test_menu_cashback_tidak_muncul_untuk_jalur_beasiswa(): void
    {
        $this->actingAs($this->mahasiswa('Beasiswa'))
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->assertDontSee(route('cashback.index'));
    }

    /**
     * Menunya hilang tanpa penjelasan akan terbaca sebagai kerusakan. Profil
     * adalah satu-satunya halaman yang masih ia punya, jadi alasannya harus
     * ada di sana.
     */
    public function test_profil_menerangkan_kenapa_tidak_ada_cashback(): void
    {
        $this->actingAs($this->mahasiswa('Beasiswa'))
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->assertSee('Beasiswa')
            ->assertSee('tidak mengajukan');
    }

    /** Jalur yang berhak tidak boleh ikut diberi keterangan itu. */
    public function test_profil_jalur_berhak_tidak_diberi_keterangan(): void
    {
        $this->actingAs($this->mahasiswa('Reguler'))
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->assertSee('Reguler')
            ->assertDontSee('tidak mengajukan');
    }

    /**
     * Jalur lain tidak boleh ikut tertutup. Tanpa tes ini, aturan yang terlalu
     * luas — misalnya menutup semua yang jalurnya bukan Reguler — lolos tanpa
     * terlihat.
     */
    public function test_jalur_lain_tetap_bisa_mengajukan(): void
    {
        $tanpa = config('pendaftaran.jalur_tanpa_cashback');
        $boleh = array_diff(config('pendaftaran.jalur_masuk'), $tanpa);

        $this->assertNotEmpty($boleh, 'Tidak ada jalur yang berhak cashback');

        foreach ($boleh as $jalur) {
            $user = $this->mahasiswa($jalur);

            $this->actingAs($user)
                ->post(route('cashback.store'), $this->dataPengajuan())
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('cashback.index'));

            $this->assertDatabaseHas('pengajuan_cashback', ['user_id' => $user->id]);

            $this->actingAs($user)
                ->get(route('profil.edit'))
                ->assertSee(route('cashback.index'));
        }
    }

    /**
     * Data mahasiswa lama jalur masuknya kosong, sebab kolomnya baru ada.
     * Menutup cashback atas dasar kolom yang tidak pernah dicatat akan menolak
     * ratusan orang yang sebenarnya berhak.
     */
    public function test_jalur_masuk_kosong_tetap_bisa_mengajukan(): void
    {
        $user = $this->mahasiswa(null);

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cashback.index'));

        $this->assertDatabaseHas('pengajuan_cashback', ['user_id' => $user->id]);
    }

    /**
     * Jalur masuk kerap baru diisi admin setelah data lama dilengkapi. Kalau
     * menunya ikut hilang saat itu, mahasiswa yang cashback-nya sudah dibayar
     * kehilangan akses ke riwayat dan bukti transfernya sendiri.
     */
    public function test_yang_sudah_punya_pengajuan_tetap_bisa_membuka_riwayatnya(): void
    {
        $user = $this->mahasiswa('Beasiswa');

        PengajuanCashback::create([
            'user_id' => $user->id,
            'tahun_ajar_id' => $this->periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => 'Budi Santoso',
            'jumlah' => 100000,
            'status' => 'dibayar',
        ]);

        $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->assertSee(route('cashback.index'));

        // Halamannya terbuka dan riwayatnya terbaca, meski formulirnya tertutup.
        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('BCA');
    }

    /**
     * Pengajuan yang masuk sebelum jalurnya dicatat harus terlihat sebagai
     * perlu diperiksa, bukan tampak biasa saja dan terbayar.
     */
    public function test_admin_diberi_peringatan_pada_pengajuan_jalur_beasiswa(): void
    {
        $user = $this->mahasiswa('Beasiswa');

        PengajuanCashback::create([
            'user_id' => $user->id,
            'tahun_ajar_id' => $this->periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => 'Budi Santoso',
            'jumlah' => 100000,
            'status' => 'menunggu',
        ]);

        $admin = User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super', 'email' => 'super@unsia.my.id',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertSee('tidak berhak cashback');
    }

    /** Pengajuan dari jalur yang berhak tidak boleh ikut diberi peringatan. */
    public function test_admin_tidak_diberi_peringatan_pada_jalur_yang_berhak(): void
    {
        $user = $this->mahasiswa('Reguler');

        PengajuanCashback::create([
            'user_id' => $user->id,
            'tahun_ajar_id' => $this->periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => 'Budi Santoso',
            'jumlah' => 100000,
            'status' => 'menunggu',
        ]);

        $admin = User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super', 'email' => 'super@unsia.my.id',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertDontSee('tidak berhak cashback');
    }
}

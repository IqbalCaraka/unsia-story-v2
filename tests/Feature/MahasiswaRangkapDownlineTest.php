<?php

namespace Tests\Feature;

use App\Models\Downline;
use App\Models\Prodi;
use App\Models\SkemaDownline;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mahasiswa yang merangkap downline.
 *
 * Mahasiswa yang sudah memakai kode referral adalah calon downline terbaik —
 * ia sudah merasakan sendiri programnya. Tapi `role` cuma satu kolom, dan
 * sebelum ini menjadikannya downline berarti:
 *
 *   - NIM, prodi, tahun ajar, gelombang, dan jalur masuknya di-NULL-kan;
 *   - cara login berpindah dari NIM ke email;
 *   - menu Cashback hilang, padahal justru dia yang pakai kode referral.
 *
 * Orang yang paling cocok jadi downline justru yang paling dirugikan. Karena
 * itu kemitraan downline dipisahkan dari role: ditentukan oleh ADA-TIDAKNYA
 * baris `downlines` yang aktif, bukan oleh nilai `role`.
 *
 * Yang dijaga berkas ini adalah bahwa pemisahan itu benar-benar berlaku, dan
 * tidak diam-diam kembali menyatu.
 */
class MahasiswaRangkapDownlineTest extends TestCase
{
    use RefreshDatabase;

    protected ?User $super = null;

    protected function superadmin(): User
    {
        return $this->super ??= User::factory()->create([
            'role' => 'superadmin',
            'nama' => 'Super',
            'email' => 'super@unsia.my.id',
        ]);
    }

    protected function skema(): SkemaDownline
    {
        return SkemaDownline::firstOrCreate(
            ['nama' => 'Reguler'],
            ['uang_pendapatan' => 50000, 'aktif' => true]
        );
    }

    /** @return array{0: Prodi, 1: TahunAjar} */
    protected function akademik(): array
    {
        return [
            Prodi::create(['nama_prodi' => 'Akuntansi']),
            TahunAjar::create([
                'tahun_ajar' => '2026/2027',
                'ganjil_genap' => 'genap',
                'nominal_cashback' => 100000,
            ]),
        ];
    }

    protected function dataMahasiswa(array $ganti = []): array
    {
        [$prodi, $ta] = $this->akademik();

        return array_merge([
            'nama' => 'Budi Santoso',
            'role' => 'mahasiswa',
            'nim' => '2201234567',
            'prodi_id' => $prodi->id,
            'tahun_ajar_id' => $ta->id,
            'gelombang' => 3,
            'jalur_masuk' => 'Reguler',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $ganti);
    }

    // ---------- Data akademiknya harus utuh ----------

    public function test_mahasiswa_rangkap_downline_tidak_kehilangan_data_akademik(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa([
                'jadi_downline' => 1,
                'status_downline' => 'aktif',
                'skema_downline_id' => $this->skema()->id,
                'kode_downline' => 'BUDIRANGKAP',
            ]))
            ->assertSessionHasNoErrors();

        $user = User::where('nim', '2201234567')->firstOrFail();

        // Inti dari seluruh perubahan ini: dia tetap mahasiswa seutuhnya.
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('2201234567', $user->nim);
        $this->assertNotNull($user->prodi_id);
        $this->assertNotNull($user->tahun_ajar_id);
        $this->assertSame(3, $user->gelombang);
        $this->assertSame('Reguler', $user->jalur_masuk);

        // Dan sekaligus punya kemitraan downline.
        $this->assertNotNull($user->downline);
        $this->assertTrue($user->downlineAktif());
        $this->assertSame(50000, $user->downline->tarif());
    }

    public function test_mahasiswa_rangkap_tetap_login_memakai_nim(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa([
                'jadi_downline' => 1,
                'status_downline' => 'aktif',
                'skema_downline_id' => $this->skema()->id,
                'kode_downline' => 'BUDIRANGKAP',
            ]))
            ->assertSessionHasNoErrors();

        // NIM-nya tidak dihapus, jadi masih bisa dipakai masuk. Email tidak
        // diisi sama sekali — mahasiswa memang tidak diwajibkan punya.
        $this->post(route('login'), [
            'login' => '2201234567',
            'password' => 'rahasia123',
        ])->assertRedirect('/profil');

        $this->assertAuthenticated();
    }

    public function test_email_tetap_opsional_bagi_mahasiswa_yang_merangkap(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa([
                'jadi_downline' => 1,
                'status_downline' => 'aktif',
                'skema_downline_id' => $this->skema()->id,
                'kode_downline' => 'BUDIRANGKAP',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull(User::where('nim', '2201234567')->firstOrFail()->email);
    }

    // ---------- Menunya dapat dua-duanya ----------

    public function test_sidebarnya_memuat_cashback_maupun_calon_mahasiswa(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa([
                'jadi_downline' => 1,
                'status_downline' => 'aktif',
                'skema_downline_id' => $this->skema()->id,
                'kode_downline' => 'BUDIRANGKAP',
            ]))
            ->assertSessionHasNoErrors();

        $user = User::where('nim', '2201234567')->firstOrFail();

        $html = $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->getContent();

        // Dicocokkan sebagai href LENGKAP beserta tanda kutip penutupnya,
        // bukan sekadar potongan alamat. Tanpa kutip penutup, alamat dashboard
        // (".../admin") ikut cocok dengan ".../admin/logout" milik tombol
        // Logout yang memang ada di setiap halaman — dan asersinya jadi
        // melaporkan hal yang tidak terjadi.
        $tautan = fn (string $rute) => 'href="'.route($rute).'"';

        $this->assertStringContainsString($tautan('cashback.index'), $html,
            'Menu Cashback hilang padahal dia masih mahasiswa');
        $this->assertStringContainsString($tautan('downline.calon.index'), $html,
            'Menu Calon Mahasiswa tidak muncul padahal dia downline aktif');

        // Dan TIDAK mendapat menu panel admin.
        $this->assertStringNotContainsString($tautan('admin.dashboard'), $html,
            'Mahasiswa rangkap downline tidak boleh melihat menu panel admin');
    }

    public function test_mahasiswa_biasa_tidak_mendapat_menu_calon_mahasiswa(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa())
            ->assertSessionHasNoErrors();

        $user = User::where('nim', '2201234567')->firstOrFail();

        $this->actingAs($user)
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->assertDontSee('href="'.route('downline.calon.index').'"', false);
    }

    // ---------- Halaman downline-nya ----------

    public function test_mahasiswa_rangkap_boleh_membuka_halaman_calon(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'nim' => '2209999999']);
        Downline::buatUntuk($user, 'aktif', $this->skema()->id);

        $this->actingAs($user)
            ->get(route('downline.calon.index'))
            ->assertStatus(200);
    }

    public function test_mahasiswa_rangkap_bisa_mendata_calon(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'nim' => '2209999999']);
        $dl = Downline::buatUntuk($user, 'aktif', $this->skema()->id);

        $this->actingAs($user)
            ->post(route('downline.calon.store'), [
                'nama' => 'Calon Dampingan',
                'no_hp' => '081234567890',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $dl->calonMahasiswa()->count());
        $this->assertSame(50000, $dl->fresh()->potensiPendapatan());
    }

    public function test_mahasiswa_rangkap_yang_dinonaktifkan_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'nim' => '2209999999']);
        Downline::buatUntuk($user, 'tidak_aktif', $this->skema()->id);

        $this->actingAs($user)
            ->get(route('downline.calon.index'))
            ->assertRedirect(route('profil.edit'));
    }

    public function test_mahasiswa_rangkap_muncul_di_performa_downline(): void
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa', 'nim' => '2209999999', 'nama' => 'Budi Mitra',
        ]);
        Downline::buatUntuk($user, 'aktif', $this->skema()->id);

        $this->actingAs($this->superadmin())
            ->get(route('admin.downline.index'))
            ->assertStatus(200)
            ->assertSee('Budi Mitra');
    }

    // ---------- Wajib berskema juga ----------

    public function test_rangkap_tanpa_skema_ditolak(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa([
                'jadi_downline' => 1,
                'status_downline' => 'aktif',
            ]))
            ->assertSessionHasErrors('skema_downline_id');

        $this->assertDatabaseCount('downlines', 0);
    }

    // ---------- Mencabut rangkapnya ----------

    /**
     * Centang dilepas: kemitraannya dinonaktifkan, bukan barisnya dihapus.
     * Kodenya harus tetap sama — kode itu mungkin sudah tersebar, dan tiap
     * calon yang sudah didata menyimpan salinannya.
     */
    public function test_mencabut_rangkap_menonaktifkan_tanpa_menghapus(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'nim' => '2209999999']);
        $dl = Downline::buatUntuk($user, 'aktif', $this->skema()->id);
        $kodeAwal = $dl->kode_downline;

        [$prodi, $ta] = $this->akademik();

        $this->actingAs($this->superadmin())
            ->put(route('admin.users.update', $user), [
                'nama' => 'Budi Santoso',
                'role' => 'mahasiswa',
                'nim' => '2209999999',
                'prodi_id' => $prodi->id,
                'tahun_ajar_id' => $ta->id,
                'gelombang' => 3,
                'jalur_masuk' => 'Reguler',
                // 'jadi_downline' sengaja tidak dikirim
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $user->unsetRelation('downline');

        $this->assertNotNull($user->downline, 'Baris downline tidak boleh dihapus');
        $this->assertSame($kodeAwal, $user->downline->kode_downline);
        $this->assertSame('tidak_aktif', $user->downline->status);
        $this->assertFalse($user->downlineAktif());
    }

    // ---------- Pengelola tidak boleh merangkap ----------

    /**
     * Admin dan superadmin menilai performa downline dan menetapkan nominal
     * skemanya, jadi tidak pantas ikut jadi yang dinilai. Centangnya hanya
     * ditawarkan kepada mahasiswa, dan server mengabaikannya untuk role lain.
     */
    public function test_admin_tidak_bisa_merangkap_downline(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), [
                'nama' => 'Admin Serakah',
                'role' => 'admin',
                'email' => 'serakah@unsia.my.id',
                'jadi_downline' => 1,
                'status_downline' => 'aktif',
                'skema_downline_id' => $this->skema()->id,
                'kode_downline' => 'BUDIRANGKAP',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertSessionHasNoErrors();

        $admin = User::where('email', 'serakah@unsia.my.id')->firstOrFail();

        $this->assertNull($admin->downline);
        $this->assertFalse($admin->downlineAktif());
    }
}

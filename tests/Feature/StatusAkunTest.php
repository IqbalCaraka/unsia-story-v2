<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Halaman Status Akun Mahasiswa.
 *
 * Menjawab satu pertanyaan: siapa yang sudah mengambil password akunnya.
 * Itu tidak bisa dibaca dari kolom password, sebab kolom itu SELALU terisi —
 * akun hasil impor pun punya hash buangan yang tidak cocok dengan password
 * mana pun. Yang menjawabnya adalah penanda password_dikirim_pada.
 */
class StatusAkunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    protected function mahasiswa(array $ganti = []): User
    {
        static $urut = 0;
        $urut++;

        return User::factory()->create(array_merge([
            'role' => 'mahasiswa',
            'nama' => 'Mahasiswa ' . $urut,
            'nim' => '220000' . $urut,
            'email' => 'mhs' . $urut . '@contoh.id',
            'terakhir_login_pada' => null,
            'password_dikirim_pada' => null,
        ], $ganti));
    }

    protected function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    protected function buka(array $parameter = [])
    {
        return $this->actingAs($this->superadmin())
            ->get(route('admin.status-akun.index', $parameter));
    }

    // ------------------------------------------------------------- penandanya

    /**
     * Penandanya terisi hanya kalau emailnya benar-benar terkirim.
     *
     * Kalau terisi lebih dulu, akun yang pengirimannya gagal akan terhitung
     * sudah mengambil password — dan orangnya tidak pernah dihubungi lagi.
     */
    public function test_penanda_terisi_setelah_password_dikirim(): void
    {
        $user = $this->mahasiswa();

        $this->assertNull($user->password_dikirim_pada);

        $this->actingAs($this->superadmin())
            ->post(route('admin.users.kirim-password', $user->id));

        $this->assertNotNull($user->fresh()->password_dikirim_pada);
    }

    public function test_penanda_tetap_kosong_saat_pengiriman_gagal(): void
    {
        $user = $this->mahasiswa();

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP tumbang'));

        $this->actingAs($this->superadmin())
            ->post(route('admin.users.kirim-password', $user->id));

        $this->assertNull($user->fresh()->password_dikirim_pada,
            'Akun terhitung sudah dikirimi padahal emailnya gagal');
    }

    public function test_penanda_terisi_juga_lewat_halaman_buat_akun(): void
    {
        $user = $this->mahasiswa();

        $this->post(route('buat-akun.kirim'), ['email' => $user->email]);

        $this->assertNotNull($user->fresh()->password_dikirim_pada);
    }

    // --------------------------------------------------------------- hitungan

    public function test_hitungan_tiap_keadaan_benar(): void
    {
        $this->mahasiswa(['password_dikirim_pada' => now()]);
        $this->mahasiswa(['password_dikirim_pada' => now()]);
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->mahasiswa();
        $this->mahasiswa(['email' => null]);

        // Admin tidak boleh ikut terhitung: halaman ini soal mahasiswa.
        User::factory()->create(['role' => 'admin']);

        $halaman = $this->buka()->assertStatus(200);
        $jumlah = $halaman->viewData('jumlah');

        $this->assertSame(5, $jumlah['semua'], 'Akun non-mahasiswa ikut terhitung');
        $this->assertSame(2, $jumlah['sudah_dikirim']);
        $this->assertSame(1, $jumlah['sudah_login']);
        $this->assertSame(1, $jumlah['belum']);
        $this->assertSame(1, $jumlah['tanpa_email']);
    }

    /**
     * "Belum ada tanda" tidak boleh memuat akun tanpa email.
     *
     * Keduanya sama-sama belum mengambil password, tetapi tindakannya
     * berbeda: yang satu tinggal dikirimi, yang satu harus diisi emailnya
     * dulu. Mencampurnya membuat daftar kerja jadi menyesatkan.
     */
    public function test_belum_ada_tanda_tidak_memuat_akun_tanpa_email(): void
    {
        $punyaEmail = $this->mahasiswa();
        $tanpaEmail = $this->mahasiswa(['email' => null]);

        $this->buka(['keadaan' => 'belum'])
            ->assertStatus(200)
            ->assertSee($punyaEmail->nim)
            ->assertDontSee($tanpaEmail->nim);
    }

    public function test_penyaring_sudah_dikirim_membuang_yang_lain(): void
    {
        $sudah = $this->mahasiswa(['password_dikirim_pada' => now()]);
        $belum = $this->mahasiswa();

        $this->buka(['keadaan' => 'sudah_dikirim'])
            ->assertStatus(200)
            ->assertSee($sudah->nim)
            ->assertDontSee($belum->nim);
    }

    public function test_pencarian_menemukan_lewat_nim_dan_email(): void
    {
        $dicari = $this->mahasiswa();
        $lainnya = $this->mahasiswa();

        $this->buka(['q' => $dicari->nim])
            ->assertSee($dicari->nim)
            ->assertDontSee($lainnya->nim);
    }

    // ----------------------------------------------------------------- tampil

    /**
     * Akun yang pernah masuk pasti pernah menerima password — kalau tidak, ia
     * tidak akan bisa masuk. Tetapi kalau itu terjadi sebelum penandanya
     * dipasang, tanggalnya tidak ada. Keadaan itu disebut apa adanya, bukan
     * dikarang tanggalnya.
     */
    public function test_akun_lama_yang_pernah_masuk_ditandai_sebelum_dicatat(): void
    {
        $this->mahasiswa(['terakhir_login_pada' => now()->subMonth()]);

        $this->buka()
            ->assertStatus(200)
            ->assertSee('Sebelum dicatat');
    }

    public function test_tombol_kirim_mati_untuk_akun_tanpa_email(): void
    {
        $this->mahasiswa(['email' => null]);

        $this->buka()
            ->assertStatus(200)
            ->assertSee('Akun ini belum punya alamat email');
    }

    public function test_halaman_hanya_untuk_superadmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.status-akun.index'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->mahasiswa())
            ->get(route('admin.status-akun.index'))
            ->assertRedirect(route('profil.edit'));
    }

    public function test_menu_hanya_tampil_untuk_superadmin(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.status-akun.index'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertDontSee(route('admin.status-akun.index'));
    }

    /**
     * Password hasil tombol kirim di halaman ini ikut tampil di halaman ini,
     * bukan hanya di halaman Pengguna. Tombolnya ada di dua tempat dan
     * jawabannya kembali ke halaman asalnya.
     */
    public function test_password_baru_tampil_di_halaman_ini(): void
    {
        $user = $this->mahasiswa();
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->from(route('admin.status-akun.index'))
            ->post(route('admin.users.kirim-password', $user->id))
            ->assertRedirect(route('admin.status-akun.index'));

        $this->actingAs($admin)
            ->get(route('admin.status-akun.index'))
            ->assertSee(session('passwordBaru'));
    }
}

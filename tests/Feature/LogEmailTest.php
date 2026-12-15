<?php

namespace Tests\Feature;

use App\Models\LogEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Pencatatan permintaan email dan panel yang menampilkannya.
 *
 * Yang dijaga di sini terutama satu hal: permintaan yang TIDAK dilayani pun
 * harus meninggalkan jejak. Sebelum ada tabel ini, hanya kegagalan kirim yang
 * tercatat — itu pun ke berkas log di server. Permintaan yang berhasil dan
 * permintaan untuk alamat tak terdaftar tidak tercatat di mana pun, sehingga
 * keluhan "saya tidak menerima email" tidak bisa ditelusuri sama sekali.
 */
class LogEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Pembatas laju memakai cache yang sama antartes; dibersihkan supaya
        // satu tes tidak menjegal tes berikutnya.
        RateLimiter::clear('buat-akun:ip:127.0.0.1');
    }

    protected function mahasiswa(array $ganti = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'mahasiswa',
            'nama' => 'Budi Santoso',
            'nim' => '2201234567',
            'email' => 'budi@contoh.id',
            'terakhir_login_pada' => null,
        ], $ganti));
    }

    protected function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    // ---------------------------------------------------------------- catatan

    public function test_pengiriman_berhasil_dicatat(): void
    {
        $user = $this->mahasiswa();

        $this->post(route('buat-akun.kirim'), ['email' => 'budi@contoh.id']);

        $this->assertDatabaseHas('log_email', [
            'tujuan' => 'budi@contoh.id',
            'user_id' => $user->id,
            'jenis' => LogEmail::JENIS_PASSWORD_AKUN,
            'status' => LogEmail::STATUS_TERKIRIM,
        ]);
    }

    public function test_pengiriman_gagal_dicatat_beserta_pesan_galatnya(): void
    {
        $user = $this->mahasiswa();

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP tumbang'));

        $this->post(route('buat-akun.kirim'), ['email' => 'budi@contoh.id']);

        $log = LogEmail::firstWhere('status', LogEmail::STATUS_GAGAL);

        $this->assertNotNull($log, 'Kegagalan kirim tidak tercatat');
        $this->assertSame($user->id, $log->user_id);
        $this->assertStringContainsString('SMTP tumbang', (string) $log->keterangan,
            'Pesan galat tidak ikut tersimpan, padahal itu yang menjelaskan kegagalannya');
    }

    /**
     * Alamat yang tidak terdaftar tetap dicatat.
     *
     * Inilah yang membedakan "permintaannya tidak pernah masuk" dari
     * "permintaannya masuk tapi alamatnya salah ketik" — dua keadaan yang
     * tampak sama dari sisi mahasiswa, tetapi penanganannya berbeda.
     */
    public function test_alamat_tak_terdaftar_dicatat_sebagai_dilewati(): void
    {
        $this->post(route('buat-akun.kirim'), ['email' => 'entahsiapa@contoh.id']);

        $log = LogEmail::firstWhere('tujuan', 'entahsiapa@contoh.id');

        $this->assertNotNull($log, 'Permintaan untuk alamat tak terdaftar tidak meninggalkan jejak');
        $this->assertSame(LogEmail::STATUS_DILEWATI, $log->status);
        $this->assertNull($log->user_id);
        $this->assertSame('Email tidak terdaftar', $log->keterangan);
    }

    public function test_akun_yang_pernah_login_dicatat_beserta_alasannya(): void
    {
        $user = $this->mahasiswa(['terakhir_login_pada' => now()]);

        $this->post(route('buat-akun.kirim'), ['email' => 'budi@contoh.id']);

        $log = LogEmail::firstWhere('tujuan', 'budi@contoh.id');

        $this->assertNotNull($log);
        $this->assertSame(LogEmail::STATUS_DILEWATI, $log->status);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('Akun sudah pernah dipakai masuk', $log->keterangan);
    }

    public function test_akun_bukan_mahasiswa_dicatat_beserta_alasannya(): void
    {
        $this->mahasiswa(['role' => 'admin']);

        $this->post(route('buat-akun.kirim'), ['email' => 'budi@contoh.id']);

        $this->assertSame('Akun bukan mahasiswa',
            LogEmail::firstWhere('tujuan', 'budi@contoh.id')?->keterangan);
    }

    /**
     * Alamat dicatat dalam bentuk yang dipakai sistem mencarinya.
     *
     * Kalau yang disimpan adalah ketikan asli apa adanya, dua permintaan untuk
     * akun yang sama bisa tercatat sebagai dua alamat berbeda hanya karena
     * beda huruf besar-kecil, dan pencarian di panel admin melewatkan salah
     * satunya.
     */
    public function test_alamat_dicatat_dalam_huruf_kecil(): void
    {
        $this->mahasiswa();

        $this->post(route('buat-akun.kirim'), ['email' => 'BUDI@contoh.id']);

        $this->assertDatabaseHas('log_email', ['tujuan' => 'budi@contoh.id']);
    }

    /**
     * Gangguan pada pencatatan tidak boleh menggagalkan pengirimannya.
     *
     * Log adalah alat bantu. Kalau tabelnya bermasalah di server, mahasiswa
     * tetap harus menerima passwordnya.
     */
    public function test_gangguan_pencatatan_tidak_menggagalkan_pengiriman(): void
    {
        $this->mahasiswa();

        \Illuminate\Support\Facades\Schema::drop('log_email');

        $this->post(route('buat-akun.kirim'), ['email' => 'budi@contoh.id'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Mail::assertSent(\App\Mail\PasswordAkunMahasiswa::class);
    }

    // ------------------------------------------------------------------ panel

    /**
     * Admin biasa dipulangkan ke dasbor, mahasiswa ke profilnya.
     *
     * Dua jawaban berbeda itu memang disengaja oleh middleware-nya — tidak ada
     * halaman buntu di panel ini. Keduanya diuji supaya perubahan pada salah
     * satu tidak diam-diam membuka halaman ini untuk yang lain.
     */
    public function test_panel_hanya_untuk_superadmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.log-email.index'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->mahasiswa())
            ->get(route('admin.log-email.index'))
            ->assertRedirect(route('profil.edit'));
    }

    public function test_panel_menampilkan_ketiga_status(): void
    {
        LogEmail::catat('a@contoh.id', LogEmail::JENIS_PASSWORD_AKUN, LogEmail::STATUS_TERKIRIM);
        LogEmail::catat('b@contoh.id', LogEmail::JENIS_PASSWORD_AKUN, LogEmail::STATUS_GAGAL,
            keterangan: 'Connection timed out');
        LogEmail::catat('c@contoh.id', LogEmail::JENIS_PASSWORD_AKUN, LogEmail::STATUS_DILEWATI,
            keterangan: 'Email tidak terdaftar');

        $this->actingAs($this->superadmin())
            ->get(route('admin.log-email.index'))
            ->assertStatus(200)
            ->assertSee('a@contoh.id')
            ->assertSee('b@contoh.id')
            ->assertSee('c@contoh.id')
            ->assertSee('Connection timed out')
            ->assertSee('Email tidak terdaftar');
    }

    public function test_penyaring_status_membuang_yang_lain(): void
    {
        LogEmail::catat('terkirim@contoh.id', LogEmail::JENIS_PASSWORD_AKUN, LogEmail::STATUS_TERKIRIM);
        LogEmail::catat('gagal@contoh.id', LogEmail::JENIS_PASSWORD_AKUN, LogEmail::STATUS_GAGAL);

        $this->actingAs($this->superadmin())
            ->get(route('admin.log-email.index', ['status' => LogEmail::STATUS_GAGAL]))
            ->assertStatus(200)
            ->assertSee('gagal@contoh.id')
            ->assertDontSee('terkirim@contoh.id');
    }

    public function test_pencarian_menemukan_lewat_alamat_maupun_nim(): void
    {
        $user = $this->mahasiswa();
        LogEmail::catat('budi@contoh.id', LogEmail::JENIS_PASSWORD_AKUN,
            LogEmail::STATUS_TERKIRIM, userId: $user->id);
        LogEmail::catat('oranglain@contoh.id', LogEmail::JENIS_PASSWORD_AKUN,
            LogEmail::STATUS_TERKIRIM);

        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->get(route('admin.log-email.index', ['q' => '2201234567']))
            ->assertSee('budi@contoh.id')
            ->assertDontSee('oranglain@contoh.id');

        $this->actingAs($admin)
            ->get(route('admin.log-email.index', ['q' => 'oranglain']))
            ->assertSee('oranglain@contoh.id')
            ->assertDontSee('budi@contoh.id');
    }

    /**
     * Penyaring tanggal memakai batas hari penuh.
     *
     * Tanpa endOfDay(), menyaring "sampai hari ini" justru membuang kejadian
     * hari ini sendiri — kesalahan yang diam-diam menyembunyikan data yang
     * paling sering dicari.
     */
    public function test_penyaring_sampai_tanggal_tidak_membuang_hari_ini(): void
    {
        LogEmail::catat('harini@contoh.id', LogEmail::JENIS_PASSWORD_AKUN, LogEmail::STATUS_TERKIRIM);

        $this->actingAs($this->superadmin())
            ->get(route('admin.log-email.index', ['sampai' => now()->toDateString()]))
            ->assertSee('harini@contoh.id');
    }

    public function test_menu_log_email_hanya_tampil_untuk_superadmin(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.log-email.index'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertDontSee(route('admin.log-email.index'));
    }
}

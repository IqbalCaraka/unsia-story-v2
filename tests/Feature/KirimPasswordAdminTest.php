<?php

namespace Tests\Feature;

use App\Mail\PasswordAkunMahasiswa;
use App\Models\LogEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Tombol "Kirim Password Baru" di panel pengguna.
 *
 * Yang dijaga di sini ada tiga.
 *
 * 1. Password yang ditampilkan ke admin benar-benar password yang berlaku —
 *    kalau tidak, admin membacakan angka yang tidak bisa dipakai masuk.
 * 2. Password itu TIDAK tersimpan di mana pun dalam bentuk teks biasa.
 * 3. Saat pengiriman gagal, password lama tidak ikut terganti. Tanpa itu
 *    gangguan email berubah menjadi penguncian akun.
 */
class KirimPasswordAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    protected function mahasiswa(array $ganti = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'mahasiswa',
            'nama' => 'Budi Santoso',
            'nim' => '2201234567',
            'email' => 'budi@contoh.id',
        ], $ganti));
    }

    protected function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    protected function kirim(User $target)
    {
        return $this->actingAs($this->superadmin())
            ->post(route('admin.users.kirim-password', $target->id));
    }

    public function test_password_baru_dikirim_ke_email_penggunanya(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user)->assertRedirect();

        Mail::assertSent(PasswordAkunMahasiswa::class,
            fn ($mail) => $mail->hasTo('budi@contoh.id'));
    }

    /**
     * Inti fiturnya: yang tampil di layar harus password yang benar-benar
     * berlaku. Kalau yang ditampilkan berbeda dari yang tersimpan, admin
     * membacakan angka yang tidak bisa dipakai masuk — dan kegagalannya baru
     * ketahuan di pihak mahasiswa.
     */
    public function test_password_yang_ditampilkan_bisa_dipakai_masuk(): void
    {
        $user = $this->mahasiswa();

        $response = $this->kirim($user);

        $ditampilkan = session('passwordBaru');

        $this->assertNotEmpty($ditampilkan, 'Password tidak ditampilkan ke admin');
        $this->assertTrue(
            Hash::check($ditampilkan, $user->fresh()->password),
            'Password yang ditampilkan berbeda dengan yang tersimpan'
        );
    }

    public function test_password_yang_ditampilkan_sama_dengan_yang_dikirim(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user);

        $ditampilkan = session('passwordBaru');

        Mail::assertSent(PasswordAkunMahasiswa::class,
            fn ($mail) => $mail->password === $ditampilkan);
    }

    /**
     * Password hanya numpang lewat di flash session, tidak disimpan.
     *
     * Diuji dari tabel users langsung: kolom mana pun yang memuat teks
     * aslinya berarti password seluruh pengguna bisa dibaca siapa saja yang
     * memegang basis data.
     */
    public function test_password_tidak_tersimpan_sebagai_teks_biasa(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user);

        $password = session('passwordBaru');
        $baris = (array) \DB::table('users')->where('id', $user->id)->first();

        foreach ($baris as $kolom => $nilai) {
            $this->assertStringNotContainsString($password, (string) $nilai,
                "Password tersimpan apa adanya di kolom users.{$kolom}");
        }

        $this->assertDatabaseMissing('log_email', ['keterangan' => $password]);
    }

    /**
     * Password lama tetap berlaku kalau pengirimannya gagal.
     *
     * Urutannya — email dulu, simpan belakangan — ada di
     * PengirimPasswordAwal. Tanpa itu, gangguan SMTP mengganti password
     * mahasiswa menjadi nilai acak yang tidak diketahui siapa pun.
     */
    public function test_password_lama_utuh_saat_pengiriman_gagal(): void
    {
        $user = $this->mahasiswa();
        $user->forceFill(['password' => Hash::make('passwordlama')])->save();

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP tumbang'));

        $this->kirim($user)->assertSessionHas('error');

        $this->assertTrue(
            Hash::check('passwordlama', $user->fresh()->password),
            'Password berubah padahal emailnya gagal dikirim'
        );
        $this->assertNull(session('passwordBaru'),
            'Password ditampilkan padahal emailnya gagal dikirim');
    }

    public function test_pengiriman_tercatat_di_log_email_sebagai_dari_admin(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user);

        $this->assertDatabaseHas('log_email', [
            'tujuan' => 'budi@contoh.id',
            'user_id' => $user->id,
            'jenis' => LogEmail::JENIS_PASSWORD_AKUN_ADMIN,
            'status' => LogEmail::STATUS_TERKIRIM,
        ]);
    }

    /**
     * Berbeda dari halaman Buat Akun yang menolak akun aktif.
     *
     * Penolakan di sana ada supaya orang lain tidak bisa mengunci mahasiswa di
     * luar akunnya. Di sini pelakunya superadmin yang sudah login, dan justru
     * akun yang sudah aktiflah yang pemiliknya lupa password.
     */
    public function test_akun_yang_sudah_pernah_login_tetap_bisa_dikirimi(): void
    {
        $user = $this->mahasiswa(['terakhir_login_pada' => now()]);

        $this->kirim($user)->assertSessionHas('passwordBaru');

        Mail::assertSent(PasswordAkunMahasiswa::class);
    }

    public function test_akun_tanpa_email_ditolak_dengan_penjelasan(): void
    {
        $user = $this->mahasiswa(['email' => null]);

        $this->kirim($user)->assertSessionHas('error');

        Mail::assertNothingSent();
        $this->assertNull(session('passwordBaru'));
    }

    // ------------------------------------------------------------- kewenangan

    public function test_admin_biasa_tidak_boleh_menekan_tombol_ini(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.users.kirim-password', $user->id))
            ->assertRedirect(route('admin.dashboard'));

        Mail::assertNothingSent();
    }

    public function test_tamu_tidak_boleh_menekan_tombol_ini(): void
    {
        $user = $this->mahasiswa();

        $this->post(route('admin.users.kirim-password', $user->id))
            ->assertRedirect('/admin/login');

        Mail::assertNothingSent();
    }

    // ------------------------------------------------------------------ panel

    public function test_tombol_tampil_di_daftar_pengguna(): void
    {
        $this->mahasiswa();

        $this->actingAs($this->superadmin())
            ->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('Kirim password baru ke budi@contoh.id');
    }

    /**
     * Tombolnya mati untuk akun tanpa email, bukan hilang.
     *
     * Tombol yang lenyap tanpa penjelasan membuat orang mengira fiturnya
     * rusak; yang mati beserta alasannya menunjukkan apa yang harus dibetulkan.
     */
    public function test_tombol_mati_untuk_akun_tanpa_email(): void
    {
        $this->mahasiswa(['email' => null]);

        $this->actingAs($this->superadmin())
            ->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('Akun ini belum punya alamat email');
    }

    public function test_password_tampil_di_layar_setelah_dikirim(): void
    {
        $user = $this->mahasiswa();

        $this->kirim($user);

        $this->actingAs($this->superadmin())
            ->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee(session('passwordBaru'))
            ->assertSee('password ini hilang dan tidak bisa');
    }

    /**
     * Sekali tampil, lalu hilang.
     *
     * Inilah yang membuat pilihan "tampil sekali" berbeda dari menyimpan
     * password: kalau ia masih ada di muatan berikutnya, berarti ia tersimpan
     * di suatu tempat dan janji itu tidak benar.
     */
    public function test_password_hilang_pada_muatan_halaman_berikutnya(): void
    {
        $user = $this->mahasiswa();
        $admin = $this->superadmin();

        $this->actingAs($admin)->post(route('admin.users.kirim-password', $user->id));
        $password = session('passwordBaru');

        // Muatan pertama: masih ada.
        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee($password);

        // Muatan kedua: sudah hilang.
        $this->actingAs($admin)->get(route('admin.users.index'))->assertDontSee($password);
    }
}

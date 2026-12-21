<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Verifikasi dua langkah untuk Super Admin.
 *
 * Yang dijaga di sini bukan "ada kolom OTP", melainkan empat hal yang
 * masing-masing bisa membatalkan seluruh gunanya tanpa terlihat rusak:
 *
 *   1. Password benar saja TIDAK cukup untuk masuk
 *   2. Tidak ada jalan memintas tantangannya
 *   3. Rahasianya tidak terbaca di basis data
 *   4. Pemasangan yang gagal tidak mengunci pemiliknya di luar
 */
class OtpSuperadminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('otp:1|127.0.0.1');
    }

    private function superadmin(array $ganti = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'superadmin',
            'email' => 'super@contoh.id',
            'password' => 'rahasia123',
        ], $ganti));
    }

    /** Super Admin dengan OTP yang sudah terpasang dan terkonfirmasi. */
    private function denganOtp(array $ganti = []): array
    {
        $pengguna = $this->superadmin($ganti);
        $rahasia = Totp::rahasiaBaru();

        $pengguna->forceFill([
            'otp_rahasia' => $rahasia,
            'otp_dikonfirmasi_pada' => now(),
        ])->save();

        return [$pengguna, $rahasia];
    }

    private function masuk(string $password = 'rahasia123', string $login = 'super@contoh.id')
    {
        return $this->post('/admin/login', ['login' => $login, 'password' => $password]);
    }

    // ---------- Password saja tidak cukup ----------

    /**
     * Inti seluruh fiturnya: password benar TIDAK langsung memasukkan.
     *
     * Kalau tes ini hijau sementara yang lain merah, fiturnya masih berguna.
     * Kalau tes ini merah, tidak ada gunanya sama sekali.
     */
    public function test_password_benar_belum_memasukkan(): void
    {
        [$pengguna] = $this->denganOtp();

        $this->masuk()->assertRedirect(route('otp.tantangan'));

        $this->assertGuest();
    }

    public function test_kode_benar_memasukkan(): void
    {
        [$pengguna, $rahasia] = $this->denganOtp();

        $this->masuk();

        $this->post(route('otp.tantangan'), ['kode' => Totp::kode($rahasia)])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_kode_salah_ditolak(): void
    {
        $this->denganOtp();
        $this->masuk();

        $this->post(route('otp.tantangan'), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    /**
     * Kode dari jendela waktu yang jauh ditolak.
     *
     * Toleransinya satu langkah ke belakang dan ke depan — sekitar 90 detik.
     * Kode kemarin tidak boleh berlaku: kalau berlaku, layar yang sempat
     * terfoto berminggu-minggu lalu masih bisa dipakai masuk.
     */
    public function test_kode_kedaluwarsa_ditolak(): void
    {
        [, $rahasia] = $this->denganOtp();
        $this->masuk();

        $kodeLama = Totp::kode($rahasia, time() - 3600);

        $this->post(route('otp.tantangan'), ['kode' => $kodeLama])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    // ---------- Tidak ada jalan memintas ----------

    /** Halaman tantangan tidak bisa dibuka tanpa melewati password dulu. */
    public function test_halaman_tantangan_menolak_tanpa_login_tertunda(): void
    {
        $this->get(route('otp.tantangan'))->assertRedirect(route('login'));
    }

    /** Mengirim kode tanpa login tertunda tidak memasukkan siapa pun. */
    public function test_verifikasi_tanpa_login_tertunda_ditolak(): void
    {
        [, $rahasia] = $this->denganOtp();

        $this->post(route('otp.tantangan'), ['kode' => Totp::kode($rahasia)])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /** Panel tetap tertutup selama tantangannya belum dilewati. */
    public function test_panel_tetap_tertutup_selama_menunggu_kode(): void
    {
        $this->denganOtp();
        $this->masuk();

        $this->get('/admin')->assertRedirect('/admin/login');
    }

    /**
     * OTP yang dimatikan dari tempat lain di tengah jalan menghentikan
     * tantangannya, bukan diam-diam meloloskannya.
     */
    public function test_tantangan_berhenti_kalau_otp_dimatikan_di_tengah_jalan(): void
    {
        [$pengguna, $rahasia] = $this->denganOtp();
        $this->masuk();

        $pengguna->matikanOtp();

        $this->post(route('otp.tantangan'), ['kode' => Totp::kode($rahasia)])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    // ---------- Hanya Super Admin ----------

    public function test_admin_biasa_masuk_tanpa_otp(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin', 'email' => 'admin@contoh.id', 'password' => 'rahasia123',
        ]);

        $this->post('/admin/login', ['login' => 'admin@contoh.id', 'password' => 'rahasia123'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_superadmin_tanpa_otp_masuk_seperti_biasa(): void
    {
        $pengguna = $this->superadmin();

        $this->masuk()->assertRedirect('/admin');

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_halaman_keamanan_tertutup_untuk_admin_biasa(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('otp.pengaturan'))
            ->assertRedirect(route('admin.dashboard'));
    }

    // ---------- Rahasianya tidak terbaca di basis data ----------

    /**
     * Rahasia TOTP yang tersimpan polos membuat seluruh lapisan ini sia-sia:
     * siapa pun yang memegang dump basis data bisa membuat kode yang sah
     * sendiri, dan password yang bocor jadi cukup untuk masuk.
     */
    public function test_rahasia_tidak_tersimpan_apa_adanya(): void
    {
        [$pengguna, $rahasia] = $this->denganOtp();

        $mentah = DB::table('users')->where('id', $pengguna->id)->value('otp_rahasia');

        $this->assertNotSame($rahasia, $mentah);
        $this->assertStringNotContainsString($rahasia, $mentah);
        $this->assertSame($rahasia, Crypt::decryptString($mentah));
    }

    /** Kode pemulihan disimpan sebagai hash, bukan kodenya sendiri. */
    public function test_kode_pemulihan_tersimpan_sebagai_hash(): void
    {
        [$pengguna] = $this->denganOtp();

        $kode = $pengguna->buatKodePemulihan();
        $mentah = DB::table('users')->where('id', $pengguna->id)->value('otp_pemulihan');

        $this->assertCount(8, $kode);

        foreach ($kode as $satu) {
            $this->assertStringNotContainsString($satu, $mentah, 'Kode pemulihan tidak boleh terbaca');
        }

        $this->assertTrue(Hash::check($kode[0], json_decode($mentah, true)[0]));
    }

    // ---------- Kode pemulihan ----------

    public function test_kode_pemulihan_bisa_dipakai_masuk(): void
    {
        [$pengguna] = $this->denganOtp();
        $kode = $pengguna->buatKodePemulihan();

        $this->masuk();

        $this->post(route('otp.tantangan'), ['kode' => $kode[0]])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($pengguna);
    }

    /**
     * Sekali pakai, lalu hangus.
     *
     * Kode pemulihan biasanya disimpan di tempat yang jauh kurang aman
     * daripada ponsel — tercetak di kertas, tersalin di catatan. Kode yang
     * bisa dipakai berulang berarti satu kebocoran berlaku selamanya.
     */
    public function test_kode_pemulihan_hangus_sesudah_dipakai(): void
    {
        [$pengguna] = $this->denganOtp();
        $kode = $pengguna->buatKodePemulihan();

        $this->masuk();
        $this->post(route('otp.tantangan'), ['kode' => $kode[0]]);
        $this->post('/admin/logout');

        $this->assertSame(7, $pengguna->fresh()->sisaKodePemulihan());

        $this->masuk();
        $this->post(route('otp.tantangan'), ['kode' => $kode[0]])->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    // ---------- Pemasangan ----------

    /**
     * Rahasia yang baru dipasang BELUM berlaku sebelum dikonfirmasi.
     *
     * Tanpa tahap ini, orang yang salah memindai QR atau jam ponselnya meleset
     * akan terkunci di luar akunnya sendiri pada percobaan masuk berikutnya —
     * dan tidak ada Terminal di server untuk membatalkannya.
     */
    public function test_rahasia_belum_dikonfirmasi_tidak_memblokir_login(): void
    {
        $pengguna = $this->superadmin();

        $this->actingAs($pengguna)->post(route('otp.pasang'))->assertRedirect(route('otp.pengaturan'));

        $this->assertNotNull($pengguna->fresh()->otp_rahasia);
        $this->assertFalse($pengguna->fresh()->otpAktif());

        $this->post('/admin/logout');

        // Masih bisa masuk seperti biasa: pemasangannya belum berlaku.
        $this->masuk()->assertRedirect('/admin');
        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_konfirmasi_dengan_kode_benar_mengaktifkan(): void
    {
        $pengguna = $this->superadmin();

        $this->actingAs($pengguna)->post(route('otp.pasang'));

        $rahasia = $pengguna->fresh()->otp_rahasia;

        $this->actingAs($pengguna)
            ->post(route('otp.konfirmasi'), ['kode' => Totp::kode($rahasia)])
            ->assertSessionHas('kodePemulihan');

        $this->assertTrue($pengguna->fresh()->otpAktif());
    }

    public function test_konfirmasi_dengan_kode_salah_tidak_mengaktifkan(): void
    {
        $pengguna = $this->superadmin();

        $this->actingAs($pengguna)->post(route('otp.pasang'));

        $this->actingAs($pengguna)
            ->post(route('otp.konfirmasi'), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertFalse($pengguna->fresh()->otpAktif());
    }

    /** Membuka halaman pemasangan berkali-kali tidak mengganti rahasianya. */
    public function test_rahasia_tidak_berganti_saat_halaman_dibuka_ulang(): void
    {
        $pengguna = $this->superadmin();

        $this->actingAs($pengguna)->post(route('otp.pasang'));
        $pertama = $pengguna->fresh()->otp_rahasia;

        $this->actingAs($pengguna)->get(route('otp.pengaturan'))->assertStatus(200);

        $this->assertSame($pertama, $pengguna->fresh()->otp_rahasia,
            'QR yang sudah terlanjur dipindai jadi tidak cocok kalau rahasianya diganti');
    }

    // ---------- Mematikan ----------

    public function test_mematikan_menuntut_password(): void
    {
        [$pengguna] = $this->denganOtp();

        $this->actingAs($pengguna)
            ->delete(route('otp.matikan'), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($pengguna->fresh()->otpAktif());
    }

    public function test_mematikan_membuang_seluruh_jejaknya(): void
    {
        [$pengguna] = $this->denganOtp();
        $pengguna->buatKodePemulihan();

        $this->actingAs($pengguna)->delete(route('otp.matikan'), ['password' => 'rahasia123']);

        $segar = $pengguna->fresh();

        $this->assertFalse($segar->otpAktif());
        $this->assertNull($segar->otp_rahasia);
        $this->assertNull($segar->otp_pemulihan);
    }

    // ---------- Pembatas percobaan ----------

    /**
     * Kodenya cuma enam digit — sejuta kemungkinan. Tanpa pembatas, satu skrip
     * bisa mencobanya semua dalam hitungan menit.
     */
    public function test_percobaan_kode_dibatasi(): void
    {
        $this->denganOtp();
        $this->masuk();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('otp.tantangan'), ['kode' => '000000']);
        }

        $this->post(route('otp.tantangan'), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            session('errors')->first('kode')
        );
    }
}

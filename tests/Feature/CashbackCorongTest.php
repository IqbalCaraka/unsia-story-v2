<?php

namespace Tests\Feature;

use App\Models\PengajuanCashback;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kartu "Jangkauan & Hasil" di panel cashback.
 *
 * Daftar pengajuan hanya memperlihatkan yang sudah mengajukan. Kartu ini
 * menjawab yang tidak terlihat dari sana: dari seluruh mahasiswa berapa yang
 * akunnya dipakai, dan dari yang dipakai berapa yang belum mengajukan.
 *
 * Yang paling dijaga di sini adalah PEMBAGINYA. Persentase dengan pembagi
 * yang keliru tetap terbaca masuk akal — ia tidak pernah tampak sebagai
 * kesalahan, hanya menuntun pada kesimpulan yang salah.
 */
class CashbackCorongTest extends TestCase
{
    use RefreshDatabase;

    protected TahunAjar $ganjil;
    protected TahunAjar $genap;
    protected int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ganjil = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'ganjil', 'nominal_cashback' => 100000,
        ]);

        $this->genap = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'genap', 'nominal_cashback' => 100000,
        ]);
    }

    protected function mahasiswa(array $ganti = []): User
    {
        $this->urutan++;

        return User::factory()->create(array_merge([
            'role' => 'mahasiswa',
            'nama' => 'Mahasiswa ' . $this->urutan,
            'nim' => '220000000' . $this->urutan,
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $this->ganjil->id,
            'terakhir_login_pada' => null,
        ], $ganti));
    }

    protected function ajukan(User $user, string $status = 'menunggu', ?TahunAjar $periode = null): PengajuanCashback
    {
        return PengajuanCashback::create([
            'user_id' => $user->id,
            'tahun_ajar_id' => ($periode ?? $this->ganjil)->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => $user->nama,
            'jumlah' => 100000,
            'status' => $status,
        ]);
    }

    protected function corong(array $parameter = []): array
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        return $this->actingAs($admin)
            ->get(route('admin.cashback.index', $parameter))
            ->assertStatus(200)
            ->viewData('corong');
    }

    // ------------------------------------------------------------- hitungan

    public function test_memisahkan_yang_pernah_masuk_dari_yang_belum(): void
    {
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->mahasiswa();

        $corong = $this->corong();

        $this->assertSame(3, $corong['total_mahasiswa']);
        $this->assertSame(2, $corong['pernah_login']);
        $this->assertSame(1, $corong['belum_login']);
    }

    /**
     * Akun non-mahasiswa tidak boleh ikut terhitung.
     *
     * Kalau admin dan superadmin ikut masuk pembagi, persentase pengaju
     * terlihat lebih kecil daripada yang sebenarnya — dan keputusan yang
     * diambil dari angka itu menjadi keliru.
     */
    public function test_admin_tidak_ikut_terhitung(): void
    {
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        User::factory()->create(['role' => 'admin', 'terakhir_login_pada' => now()]);

        $corong = $this->corong();

        $this->assertSame(1, $corong['total_mahasiswa']);
        $this->assertSame(1, $corong['pernah_login']);
    }

    public function test_memisahkan_yang_sudah_dan_belum_mengajukan(): void
    {
        $a = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $b = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->ajukan($a);
        $this->ajukan($b);

        $corong = $this->corong();

        $this->assertSame(2, $corong['login_dan_mengajukan']);
        $this->assertSame(1, $corong['login_belum_mengajukan']);
    }

    /**
     * Mahasiswa yang belum pernah masuk tidak boleh masuk kelompok
     * "sudah masuk, belum mengajukan".
     *
     * Dua kelompok itu butuh tindakan berbeda: yang satu diajak mengajukan,
     * yang satu diajak masuk dulu. Mencampurnya membuat angkanya tidak bisa
     * ditindaklanjuti.
     */
    public function test_yang_belum_pernah_masuk_tidak_masuk_kelompok_belum_mengajukan(): void
    {
        $this->mahasiswa();
        $this->mahasiswa();

        $corong = $this->corong();

        $this->assertSame(0, $corong['login_belum_mengajukan']);
        $this->assertSame(2, $corong['belum_login']);
    }

    /**
     * Satu orang dihitung sekali walau mengajukan dua kali.
     *
     * Kalau tidak, "berapa mahasiswa yang mengajukan" ikut membesar tiap kali
     * ada pengajuan ulang, dan bisa melampaui jumlah mahasiswanya sendiri.
     */
    public function test_pengajuan_berulang_tidak_menggandakan_orangnya(): void
    {
        $a = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->ajukan($a, 'ditolak');
        $this->ajukan($a, 'menunggu');

        $corong = $this->corong();

        $this->assertSame(1, $corong['login_dan_mengajukan'], 'Orangnya terhitung dua kali');
        $this->assertSame(2, $corong['pengajuan_total'], 'Pengajuannya justru harus dua');
    }

    public function test_hasil_pengajuan_dipecah_per_status(): void
    {
        $a = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $b = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $c = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $d = $this->mahasiswa(['terakhir_login_pada' => now()]);

        $this->ajukan($a, 'dibayar');
        $this->ajukan($b, 'diverifikasi');
        $this->ajukan($c, 'menunggu');
        $this->ajukan($d, 'ditolak');

        $corong = $this->corong();

        $this->assertSame(4, $corong['pengajuan_total']);
        $this->assertSame(1, $corong['pengajuan_dibayar']);
        $this->assertSame(1, $corong['pengajuan_siap_bayar']);
        $this->assertSame(1, $corong['pengajuan_menunggu']);
        $this->assertSame(1, $corong['pengajuan_ditolak']);
    }

    // --------------------------------------------------------- penyaring

    /**
     * Penyaring periode membatasi PENGAJUANNYA, bukan mahasiswanya.
     *
     * Jumlah mahasiswa tidak berubah saat periode dipilih — mereka tetap ada.
     * Yang berubah adalah siapa yang terhitung sudah mengajukan pada periode
     * itu.
     */
    public function test_penyaring_periode_membatasi_pengajuan_bukan_mahasiswa(): void
    {
        $a = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $b = $this->mahasiswa(['terakhir_login_pada' => now()]);

        $this->ajukan($a, 'menunggu', $this->ganjil);
        $this->ajukan($b, 'menunggu', $this->genap);

        $ganjil = $this->corong(['tahun_ajar_id' => $this->ganjil->id]);

        $this->assertSame(2, $ganjil['total_mahasiswa'], 'Jumlah mahasiswa ikut tersaring periode');
        $this->assertSame(2, $ganjil['pernah_login']);
        $this->assertSame(1, $ganjil['login_dan_mengajukan']);
        $this->assertSame(1, $ganjil['login_belum_mengajukan']);
        $this->assertSame(1, $ganjil['pengajuan_total']);
    }

    /**
     * Kotak pencarian sengaja TIDAK mempengaruhi kartu ini.
     *
     * Mencari satu nama lalu membaca "100% mahasiswa sudah mengajukan" adalah
     * kesimpulan yang salah dari angka yang benar.
     */
    public function test_pencarian_tidak_mempengaruhi_angka_menyeluruh(): void
    {
        $a = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->ajukan($a);

        $corong = $this->corong(['q' => $a->nama]);

        $this->assertSame(2, $corong['total_mahasiswa']);
        $this->assertSame(1, $corong['login_dan_mengajukan']);
    }

    // ------------------------------------------------------------ selisih

    /**
     * Pengajuan dari sebelum waktu login dicatat tidak boleh hilang dari
     * hitungan, tetapi selisihnya harus bisa dijelaskan.
     */
    public function test_pengaju_tanpa_tanda_login_dihitung_terpisah(): void
    {
        $lama = $this->mahasiswa();
        $this->ajukan($lama);

        $corong = $this->corong();

        $this->assertSame(1, $corong['mengajukan']);
        $this->assertSame(0, $corong['login_dan_mengajukan']);
        $this->assertSame(1, $corong['mengajukan_tanpa_tanda_login']);
    }

    // ------------------------------------------------------------- tampil

    public function test_kartu_tampil_di_halaman(): void
    {
        $a = $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->mahasiswa(['terakhir_login_pada' => now()]);
        $this->ajukan($a, 'dibayar');

        $this->actingAs(User::factory()->create(['role' => 'superadmin']))
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertSee('Jangkauan')
            ->assertSee('Pernah masuk ke akunnya')
            ->assertSee('Sudah dibayar')
            // Pembaginya ikut tertulis, bukan persentase telanjang.
            ->assertSee('dari 2 yang pernah masuk');
    }

    /**
     * Tidak boleh error saat belum ada data sama sekali.
     *
     * Pembagi nol adalah keadaan yang pasti terjadi di hari pertama, dan
     * halaman yang mati di hari pertama tidak akan pernah dipercaya lagi.
     */
    public function test_tidak_error_saat_belum_ada_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']))
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertSee('0%');
    }
}

<?php

namespace Tests\Feature;

use App\Models\LogCashback;
use App\Models\PengajuanCashback;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Nomor rekening, nama pemiliknya, dan catatan log cashback: terenkripsi di
 * basis data, asli di aplikasi.
 *
 * KETIGANYA SEKALIGUS, bukan satu per satu. Catatan log dirangkai dari nomor
 * rekening dan nama pemiliknya — "{penyedia} {nomor} a.n. {nama}" — sehingga
 * mengenkripsi kolom nomor saja tidak menutup apa pun: nomornya tetap terbaca
 * utuh di tabel log. Itu bukan dugaan, melainkan yang terbaca dari backup
 * produksi: 49 dari 98 catatan memuat deretan angka panjang.
 */
class CashbackTerenkripsiTest extends TestCase
{
    use RefreshDatabase;

    private TahunAjar $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027',
            'ganjil_genap' => 'ganjil',
            'nominal_cashback' => 100000,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    private function mahasiswa(): User
    {
        return User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => 'Budi Santoso',
            'nim' => '2200000001',
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $this->periode->id,
        ]);
    }

    private function pengajuan(array $ganti = []): PengajuanCashback
    {
        return PengajuanCashback::create(array_merge([
            'user_id' => $this->mahasiswa()->id,
            'tahun_ajar_id' => $this->periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => 'Budi Santoso',
            'jumlah' => 100000,
            'status' => 'menunggu',
        ], $ganti));
    }

    private function mentah(string $tabel, int $id, string $kolom): ?string
    {
        return DB::table($tabel)->where('id', $id)->value($kolom);
    }

    // ---------- Tersimpan terenkripsi ----------

    public function test_nomor_rekening_tidak_tersimpan_apa_adanya(): void
    {
        $p = $this->pengajuan(['nomor' => '1234567890']);

        $mentah = $this->mentah('pengajuan_cashback', $p->id, 'nomor');

        $this->assertStringNotContainsString('1234567890', $mentah);
        $this->assertSame('1234567890', Crypt::decryptString($mentah));
    }

    /**
     * Nama pemilik rekening ikut dienkripsi.
     *
     * Nomor tanpa nama masih bisa disalahgunakan, dan nama tanpa nomor memberi
     * tahu siapa saja yang pernah menerima pembayaran. Mengenkripsi salah
     * satunya saja tidak menutup apa pun.
     */
    public function test_nama_pemilik_rekening_tidak_tersimpan_apa_adanya(): void
    {
        $p = $this->pengajuan(['atas_nama' => 'Budi Santoso']);

        $mentah = $this->mentah('pengajuan_cashback', $p->id, 'atas_nama');

        $this->assertStringNotContainsString('Budi Santoso', $mentah);
        $this->assertSame('Budi Santoso', Crypt::decryptString($mentah));
    }

    public function test_catatan_log_tidak_tersimpan_apa_adanya(): void
    {
        $p = $this->pengajuan();

        $log = LogCashback::catat($p, 'diajukan', null, null, 'menunggu', 'BCA 1234567890 a.n. Budi Santoso');

        $mentah = $this->mentah('log_cashback', $log->id, 'catatan');

        $this->assertStringNotContainsString('1234567890', $mentah, 'Nomor rekening tidak boleh terbaca di catatan log');
        $this->assertStringNotContainsString('Budi Santoso', $mentah);
        $this->assertSame('BCA 1234567890 a.n. Budi Santoso', Crypt::decryptString($mentah));
    }

    /** Aplikasi membaca nilai asli, tanpa perlu tahu kolomnya terenkripsi. */
    public function test_aplikasi_membaca_nilai_asli(): void
    {
        $p = $this->pengajuan()->fresh();

        $this->assertSame('1234567890', $p->nomor);
        $this->assertSame('Budi Santoso', $p->atas_nama);
        $this->assertSame('BCA 1234567890 a.n. Budi Santoso', $p->tujuan);
    }

    /**
     * Catatan log yang dirangkai aplikasi tetap tersimpan terenkripsi.
     *
     * Ini jalur yang sebenarnya dipakai: CashbackController menuliskan
     * $pengajuan->tujuan ke catatan, dan accessor itu memulangkan nomor asli.
     * Kalau catatannya tidak ikut dienkripsi, nomornya kembali polos di log
     * meski kolom nomornya sendiri sudah terenkripsi.
     */
    public function test_catatan_dari_accessor_tujuan_ikut_terenkripsi(): void
    {
        $p = $this->pengajuan();

        $log = LogCashback::catat($p, 'diajukan', null, null, 'menunggu', 'Transfer Bank — '.$p->tujuan);

        $mentah = $this->mentah('log_cashback', $log->id, 'catatan');

        $this->assertStringNotContainsString('1234567890', $mentah);
        $this->assertStringContainsString('1234567890', $log->fresh()->catatan, 'Admin tetap harus bisa membacanya');
    }

    public function test_catatan_kosong_tetap_kosong(): void
    {
        $p = $this->pengajuan();

        $log = LogCashback::catat($p, 'dibatalkan', null, 'menunggu', 'dibatalkan');

        $this->assertNull($this->mentah('log_cashback', $log->id, 'catatan'));
        $this->assertNull($log->fresh()->catatan);
    }

    // ---------- Baris lama yang masih polos ----------

    /**
     * Baris lama tidak boleh menjatuhkan halaman.
     *
     * Produksi punya 49 pengajuan dan 98 catatan log dalam bentuk polos, dan
     * hosting yang dipakai tidak punya akses Terminal — jadi tidak ada cara
     * mengubahnya massal sebelum kodenya hidup.
     */
    public function test_nilai_polos_lama_tetap_terbaca(): void
    {
        $p = $this->pengajuan();

        DB::table('pengajuan_cashback')->where('id', $p->id)
            ->update(['nomor' => '9876543210', 'atas_nama' => 'Siti Aminah']);

        $segar = $p->fresh();

        $this->assertSame('9876543210', $segar->nomor);
        $this->assertSame('Siti Aminah', $segar->atas_nama);
        $this->assertTrue($segar->kolomMasihPolos('nomor'));
        $this->assertTrue($segar->adaTeksPolos());
    }

    public function test_halaman_panel_tidak_jatuh_oleh_nilai_polos(): void
    {
        $p = $this->pengajuan();
        DB::table('pengajuan_cashback')->where('id', $p->id)
            ->update(['nomor' => '9876543210', 'atas_nama' => 'Siti Aminah']);

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200);
    }

    // ---------- Tombol enkripsi data lama ----------

    public function test_tombol_mengenkripsi_kedua_tabel(): void
    {
        $p = $this->pengajuan();
        $log = LogCashback::catat($p, 'diajukan', null, null, 'menunggu', 'BCA 1234567890 a.n. Budi');

        // Dikembalikan ke bentuk polos, meniru data yang sudah ada di produksi.
        DB::table('pengajuan_cashback')->where('id', $p->id)
            ->update(['nomor' => '9876543210', 'atas_nama' => 'Siti Aminah']);
        DB::table('log_cashback')->where('id', $log->id)
            ->update(['catatan' => 'BCA 9876543210 a.n. Siti Aminah']);

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.enkripsi-data-lama'))
            ->assertRedirect();

        $nomor = $this->mentah('pengajuan_cashback', $p->id, 'nomor');
        $catatan = $this->mentah('log_cashback', $log->id, 'catatan');

        $this->assertStringNotContainsString('9876543210', $nomor);
        $this->assertStringNotContainsString('9876543210', $catatan, 'Catatan log harus ikut, kalau tidak nomornya tetap terbaca');
        $this->assertSame('9876543210', Crypt::decryptString($nomor));
        $this->assertSame('BCA 9876543210 a.n. Siti Aminah', Crypt::decryptString($catatan));
    }

    /** Yang sudah terenkripsi tidak disentuh dua kali. */
    public function test_nilai_yang_sudah_terenkripsi_dilewati(): void
    {
        $p = $this->pengajuan();
        $sebelum = $this->mentah('pengajuan_cashback', $p->id, 'nomor');

        $this->actingAs($this->admin())->post(route('admin.cashback.enkripsi-data-lama'));

        $this->assertSame($sebelum, $this->mentah('pengajuan_cashback', $p->id, 'nomor'));
    }

    public function test_peringatan_muncul_dan_hilang_sendiri(): void
    {
        $p = $this->pengajuan();
        DB::table('pengajuan_cashback')->where('id', $p->id)->update(['nomor' => '9876543210']);

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertSee('masih tersimpan tanpa enkripsi');

        $this->actingAs($this->admin())->post(route('admin.cashback.enkripsi-data-lama'));

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertDontSee('masih tersimpan tanpa enkripsi');
    }

    /** Hitungan data polos dibaca dari seluruh tabel, bukan yang tersaring saja. */
    public function test_hitungan_data_polos_mencakup_kedua_tabel(): void
    {
        $p = $this->pengajuan();
        $log = LogCashback::catat($p, 'diajukan', null, null, 'menunggu', 'catatan');

        DB::table('pengajuan_cashback')->where('id', $p->id)->update(['nomor' => '9876543210']);
        DB::table('log_cashback')->where('id', $log->id)->update(['catatan' => 'BCA 9876543210']);

        $data = $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->viewData('dataPolos');

        $this->assertSame(1, $data['pengajuan']);
        $this->assertSame(1, $data['log']);
        $this->assertSame(2, $data['total']);
    }

    // ---------- Kolom cukup panjang ----------

    /**
     * Kolomnya harus muat menampung ciphertext.
     *
     * Semula varchar(50) dan varchar(150). Pada mode non-strict MySQL
     * memotongnya DIAM-DIAM, dan nilai yang terpotong tidak bisa didekripsi
     * lagi selamanya.
     */
    public function test_kolomnya_cukup_panjang_untuk_ciphertext(): void
    {
        $p = $this->pengajuan([
            'nomor' => '1234567890123456',
            'atas_nama' => 'Nama Yang Cukup Panjang Untuk Diuji Sekali',
        ]);

        foreach (['nomor' => '1234567890123456', 'atas_nama' => 'Nama Yang Cukup Panjang Untuk Diuji Sekali'] as $kolom => $asli) {
            $mentah = $this->mentah('pengajuan_cashback', $p->id, $kolom);

            $this->assertGreaterThan(100, strlen($mentah), "Ciphertext {$kolom} jauh lebih panjang dari nilainya");
            $this->assertSame($asli, Crypt::decryptString($mentah), "Kalau {$kolom} terpotong, ini yang gagal");
        }
    }

    /** Daftar kolom terenkripsi dibaca dari cast, bukan ditulis ulang. */
    public function test_daftar_kolom_terenkripsi_diambil_dari_cast(): void
    {
        $this->assertEqualsCanonicalizing(
            ['nomor', 'atas_nama'],
            $this->pengajuan()->kolomTerenkripsi()
        );

        $this->assertSame(['catatan'], (new LogCashback)->kolomTerenkripsi());
    }
}

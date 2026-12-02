<?php

namespace Tests\Feature;

use App\Models\LogCashback;
use App\Models\PengajuanCashback;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Halaman audit cashback, dan keutuhan jejaknya.
 *
 * Panel /admin/cashback hanya menampilkan keadaan terakhir tiap pengajuan.
 * Pertanyaan audit — siapa memutuskan apa, kapan, dan berapa uang yang sudah
 * keluar — tidak bisa dijawab dari sana.
 */
class LogCashbackAuditTest extends TestCase
{
    use RefreshDatabase;

    protected TahunAjar $periode;
    protected ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'genap', 'nominal_cashback' => 100000,
        ]);
    }

    protected function admin(): User
    {
        return $this->admin ??= User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super Admin', 'email' => 'super@unsia.my.id',
        ]);
    }

    protected int $urutan = 0;

    protected function mahasiswa(string $nama = 'Budi Santoso'): User
    {
        $this->urutan++;

        return User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => $nama,
            'nim' => '220000000'.$this->urutan,
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $this->periode->id,
            'jalur_masuk' => 'Reguler',
        ]);
    }

    /**
     * Angka pada kartu ringkasan "Dana keluar".
     *
     * Dibaca dari kartunya, bukan dicari di seluruh halaman: nominal yang sama
     * juga muncul di kolom Jumlah tiap baris, sehingga assertSee() atas angka
     * itu akan lulus walau ringkasannya salah hitung — persis kekeliruan yang
     * membuat tes ini sempat tidak menangkap apa pun.
     */
    protected function danaKeluarTampil(string $html): string
    {
        $cocok = preg_match(
            '#Dana keluar</div>\s*<div[^>]*>\s*(Rp [\d.]+)#',
            $html,
            $bagian
        );

        $this->assertSame(1, $cocok, 'Kartu ringkasan "Dana keluar" tidak ditemukan di halaman');

        return $bagian[1];
    }

    protected function pengajuan(User $user, string $status = 'menunggu'): PengajuanCashback
    {
        return PengajuanCashback::create([
            'user_id' => $user->id,
            'tahun_ajar_id' => $this->periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => $user->nama_lengkap,
            'jumlah' => 100000,
            'status' => $status,
        ]);
    }

    // ----------------------------------------------------------------
    // Keutuhan jejak: bukti yang diganti tidak boleh hilang
    // ----------------------------------------------------------------

    /**
     * Inti perubahannya.
     *
     * Sebelumnya berkas bukti lama dihapus dari disk saat admin menggantinya.
     * Akibatnya justru berkas yang paling perlu diperiksa kalau penggantiannya
     * yang dipersoalkan — bukti yang semula dilampirkan — tidak ada lagi.
     */
    public function test_bukti_lama_tidak_dihapus_saat_diganti(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf-awal.jpg'),
            ])->assertSessionHasNoErrors();

        $pathAwal = $pengajuan->fresh()->bukti_path;
        $this->assertNotNull($pathAwal);
        Storage::disk('local')->assertExists($pathAwal);

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf-benar.jpg'),
                'alasan' => 'Semula terunggah tangkapan layar yang salah.',
            ])->assertSessionHasNoErrors();

        $pathBaru = $pengajuan->fresh()->bukti_path;

        $this->assertNotSame($pathAwal, $pathBaru, 'Berkas pengganti harus tersimpan dengan nama lain');

        Storage::disk('local')->assertExists($pathBaru);
        Storage::disk('local')->assertExists($pathAwal);
    }

    /** Tiap peristiwa menunjuk bukti yang berlaku saat itu, bukan bukti terakhir. */
    public function test_setiap_peristiwa_menunjuk_buktinya_sendiri(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf-awal.jpg'),
            ]);

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf-benar.jpg'),
                'alasan' => 'Salah unggah.',
            ]);

        $logBayar = LogCashback::where('pengajuan_cashback_id', $pengajuan->id)
            ->where('aksi', 'dibayar')->firstOrFail();
        $logGanti = LogCashback::where('pengajuan_cashback_id', $pengajuan->id)
            ->where('aksi', 'bukti_diganti')->firstOrFail();

        $this->assertSame('tf-awal.jpg', $logBayar->bukti_nama);
        $this->assertSame('tf-benar.jpg', $logGanti->bukti_nama);
        $this->assertNotSame($logBayar->bukti_path, $logGanti->bukti_path);

        // Keduanya masih bisa dibuka — termasuk yang sudah tidak terpakai lagi.
        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log.bukti', $logBayar->id))
            ->assertStatus(200);

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log.bukti', $logGanti->id))
            ->assertStatus(200);
    }

    public function test_bukti_log_bisa_dilihat_dan_diunduh(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf.jpg'),
            ]);

        $log = LogCashback::where('aksi', 'dibayar')->firstOrFail();

        // Tanpa ?unduh: ditampilkan di tempat, bukan dipaksa terunduh.
        //
        // Yang diuji nilai Content-Disposition-nya, bukan ada-tidaknya header
        // itu: keduanya mengirimkannya, dan justru "inline" lawan "attachment"
        // yang menentukan apakah berkasnya terbuka atau mengisi folder unduhan.
        $inline = $this->actingAs($this->admin())
            ->get(route('admin.cashback.log.bukti', $log->id))
            ->assertStatus(200)
            ->headers->get('Content-Disposition');

        $this->assertStringStartsWith('inline', $inline);

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log.bukti', [$log->id, 'unduh' => 1]))
            ->assertStatus(200)
            ->assertDownload('tf.jpg');
    }

    /** Peristiwa tanpa bukti tidak boleh melayani berkas apa pun. */
    public function test_log_tanpa_bukti_membalas_404(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $log = LogCashback::catat($pengajuan, 'diajukan', $pengajuan->user_id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log.bukti', $log->id))
            ->assertStatus(404);
    }

    public function test_mahasiswa_tidak_bisa_membuka_halaman_log(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('admin.cashback.log'))
            ->assertRedirect(route('profil.edit'));
    }

    // ----------------------------------------------------------------
    // Halaman audit
    // ----------------------------------------------------------------

    public function test_halaman_log_menampilkan_siapa_melakukan_apa(): void
    {
        $mahasiswa = $this->mahasiswa('Siti Aminah');
        $pengajuan = $this->pengajuan($mahasiswa);

        LogCashback::catat($pengajuan, 'diajukan', $mahasiswa->id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf.jpg'),
            ]);

        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->assertSee('Siti Aminah')
            ->assertSee($mahasiswa->nim)
            ->assertSee('Diajukan mahasiswa')
            ->assertSee('Dibayar admin')
            // Pelakunya, bukan hanya jenis peristiwanya.
            ->assertSee('Super Admin')
            ->getContent();

        // Perpindahan statusnya terbaca, bukan hanya label aksinya.
        $this->assertStringContainsString('menunggu', $html);
    }

    /** Waktunya sampai ke detik: peristiwa sehari yang sama harus bisa diurutkan. */
    public function test_waktu_peristiwa_tampil_sampai_detik(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());
        $log = LogCashback::catat($pengajuan, 'diajukan', $pengajuan->user_id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->assertSee(\App\Support\Waktu::lengkap($log->created_at));
    }

    /**
     * Dana keluar dihitung dari peristiwa pembayaran, bukan dari status
     * pengajuan sekarang: uang yang sudah berpindah harus tetap terhitung
     * walau statusnya kemudian berubah.
     */
    public function test_total_dana_keluar_dijumlah_dari_peristiwa_pembayaran(): void
    {
        foreach (range(1, 3) as $i) {
            $pengajuan = $this->pengajuan($this->mahasiswa("Mahasiswa {$i}"));

            $this->actingAs($this->admin())
                ->post(route('admin.cashback.bayar', $pengajuan->id), [
                    'bukti' => UploadedFile::fake()->image("tf{$i}.jpg"),
                ]);
        }

        // Satu pengajuan lain yang ditolak: tidak boleh ikut terhitung.
        $ditolak = $this->pengajuan($this->mahasiswa('Ditolak'));
        $this->actingAs($this->admin())
            ->patch(route('admin.cashback.tolak', $ditolak->id), [
                'catatan_admin' => 'Rekening bukan atas nama sendiri.',
            ]);

        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->getContent();

        $this->assertSame('Rp 300.000', $this->danaKeluarTampil($html));
    }

    /** Pembayaran yang statusnya berubah setelahnya tetap terhitung. */
    public function test_dana_keluar_tetap_terhitung_walau_status_berubah(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf.jpg'),
            ]);

        // Keadaan yang hanya mungkin lewat campur tangan langsung, dan justru
        // itulah yang audit harus bisa menangkap.
        $pengajuan->update(['status' => 'dibatalkan']);

        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->getContent();

        // Kalau totalnya dihitung dari status pengajuan, angka ini jadi Rp 0 —
        // padahal uangnya sudah berpindah dan buktinya ada di log.
        $this->assertSame('Rp 100.000', $this->danaKeluarTampil($html));
    }

    /**
     * Satu pengajuan dengan dua peristiwa "dibayar" tetap dihitung sekali.
     *
     * Keadaan itu tidak bisa terjadi lewat panel — pengajuan yang sudah dibayar
     * ditolak di langkah pertama — tetapi bisa muncul dari campur tangan
     * langsung ke basis data, dan laporan keuangan yang melebih-lebihkan
     * pengeluaran adalah justru hal yang audit harus cegah.
     */
    public function test_dua_peristiwa_dibayar_pada_satu_pengajuan_dihitung_sekali(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf.jpg'),
            ]);

        LogCashback::catat($pengajuan, 'dibayar', $this->admin()->id, 'dibayar', 'dibayar',
            'Baris kembar.');

        $this->assertSame(2, LogCashback::where('pengajuan_cashback_id', $pengajuan->id)
            ->where('aksi', 'dibayar')->count());

        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->getContent();

        $this->assertSame('Rp 100.000', $this->danaKeluarTampil($html));
    }

    public function test_penyaring_aksi_mempersempit_daftar(): void
    {
        $mahasiswa = $this->mahasiswa('Andi Wijaya');
        $pengajuan = $this->pengajuan($mahasiswa);

        LogCashback::catat($pengajuan, 'diajukan', $mahasiswa->id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->patch(route('admin.cashback.tolak', $pengajuan->id), [
                'catatan_admin' => 'Nomor rekening tidak terbaca.',
            ]);

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log', ['aksi' => 'ditolak']))
            ->assertStatus(200)
            ->assertSee('Nomor rekening tidak terbaca.')
            ->assertDontSee('Diajukan mahasiswa');
    }

    public function test_penyaring_mahasiswa_mempersempit_daftar(): void
    {
        $a = $this->mahasiswa('Budi Santoso');
        $b = $this->mahasiswa('Siti Aminah');

        LogCashback::catat($this->pengajuan($a), 'diajukan', $a->id, null, 'menunggu');
        LogCashback::catat($this->pengajuan($b), 'diajukan', $b->id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log', ['q' => 'Siti']))
            ->assertStatus(200)
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    /**
     * Batas "sampai" harus mencakup hari itu seutuhnya. Tanpa endOfDay(),
     * menyaring sampai hari ini justru membuang peristiwa hari ini sendiri.
     */
    public function test_penyaring_tanggal_mencakup_hari_penuh(): void
    {
        $mahasiswa = $this->mahasiswa('Budi Santoso');
        LogCashback::catat($this->pengajuan($mahasiswa), 'diajukan', $mahasiswa->id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log', [
                'dari' => now()->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertStatus(200)
            ->assertSee('Budi Santoso');
    }

    public function test_peristiwa_di_luar_rentang_tanggal_tidak_ikut(): void
    {
        $mahasiswa = $this->mahasiswa('Budi Santoso');
        $log = LogCashback::catat($this->pengajuan($mahasiswa), 'diajukan', $mahasiswa->id, null, 'menunggu');

        $log->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log', [
                'dari' => now()->subDays(2)->toDateString(),
            ]))
            ->assertStatus(200)
            ->assertDontSee('Budi Santoso');
    }

    /**
     * Daftar penyaring dibangun dari LogCashback::AKSI, bukan ditulis ulang di
     * Blade — kalau tidak, peristiwa baru tidak akan pernah bisa disaring dan
     * tak seorang pun menyadarinya.
     */
    public function test_semua_aksi_tersedia_sebagai_penyaring(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->getContent();

        foreach (array_keys(LogCashback::AKSI) as $aksi) {
            $this->assertStringContainsString(
                'aksi='.$aksi,
                $html,
                "Aksi \"{$aksi}\" tidak tersedia sebagai penyaring"
            );
        }
    }

    /** Lognya tetap terbaca walau akun pelakunya sudah dihapus. */
    public function test_log_tetap_terbaca_setelah_akun_pelaku_dihapus(): void
    {
        $mahasiswa = $this->mahasiswa('Budi Santoso');
        $pengajuan = $this->pengajuan($mahasiswa);

        LogCashback::catat($pengajuan, 'diajukan', $mahasiswa->id, null, 'menunggu');

        $lain = User::factory()->create([
            'role' => 'admin', 'nama' => 'Admin Lama', 'email' => 'lama@unsia.my.id',
        ]);
        LogCashback::catat($pengajuan, 'ditolak', $lain->id, 'menunggu', 'ditolak', 'Alasan.');
        $lain->delete();

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->assertSee('akun telah dihapus');
    }

    /**
     * Berkas bisa hilang dari penyimpanan karena dibersihkan dari luar
     * aplikasi. Itu temuan audit, jadi harus terlihat — bukan disembunyikan
     * menjadi tombol yang menghasilkan 404.
     */
    public function test_bukti_yang_hilang_dari_penyimpanan_dilaporkan(): void
    {
        $pengajuan = $this->pengajuan($this->mahasiswa());

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('tf.jpg'),
            ]);

        $log = LogCashback::where('aksi', 'dibayar')->firstOrFail();
        Storage::disk('local')->delete($log->bukti_path);

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log'))
            ->assertStatus(200)
            ->assertSee('tidak ditemukan di penyimpanan');
    }

    /** Nominal hanya pada peristiwa yang memindahkan uang. */
    public function test_nominal_tidak_dicantumkan_pada_peristiwa_tanpa_uang_keluar(): void
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = $this->pengajuan($mahasiswa);

        LogCashback::catat($pengajuan, 'diajukan', $mahasiswa->id, null, 'menunggu');

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.log', ['aksi' => 'diajukan']))
            ->assertStatus(200)
            ->assertDontSee('Rp 100.000');
    }

    public function test_menu_log_tersedia_di_panel(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->assertSee(route('admin.cashback.log'))
            ->assertSee('Log Cashback');
    }
}

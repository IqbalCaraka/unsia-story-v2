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

class LogCashbackTest extends TestCase
{
    use RefreshDatabase;

    protected TahunAjar $periode;
    protected ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'genap', 'nominal_cashback' => 100000,
        ]);
    }

    protected function admin(): User
    {
        return $this->admin ??= User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Admin Satu', 'email' => 'admin1@unsia.my.id',
        ]);
    }

    protected function mahasiswa(string $nama = 'Budi Santoso'): User
    {
        return User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => $nama,
            'nim' => '220000'.random_int(1000, 9999),
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $this->periode->id,
        ]);
    }

    protected function data(array $ganti = []): array
    {
        return array_merge([
            'tahun_ajar_id' => $this->periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
        ], $ganti);
    }

    // ---------- Nama penerima ----------

    /**
     * Nama pemilik rekening tidak lagi ditanyakan ke mahasiswa; ia diambil
     * dari data pendaftaran. Kiriman form apa pun tidak boleh mengubahnya,
     * kalau tidak mahasiswa bisa mengaku-aku nama orang lain.
     */
    public function test_nama_penerima_diambil_dari_data_mahasiswa(): void
    {
        $user = $this->mahasiswa('Budi Santoso');

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->data(['atas_nama' => 'Siti Aminah']))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'Budi Santoso',
            PengajuanCashback::where('user_id', $user->id)->value('atas_nama'),
            'Nama penerima harus mengikuti data mahasiswa, bukan isian form'
        );
    }

    /**
     * Karena namanya tidak diketik sendiri, mahasiswa harus melihat nama mana
     * yang akan dicocokkan admin — sebelum menulis rekeningnya, bukan setelah
     * pengajuannya ditolak.
     */
    public function test_formulir_memampang_nama_penerima(): void
    {
        $html = $this->actingAs($this->mahasiswa('Budi Santoso'))
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        // Diperiksa di dalam blok peringatannya, bukan di seluruh halaman:
        // nama mahasiswa juga muncul di bilah navigasi, sehingga asersi
        // selebar halaman akan lolos meski peringatannya dihapus.
        preg_match('#<div class="alert alert-danger.*?</div>\s*</div>\s*</div>#s', $html, $blok);

        $this->assertNotEmpty($blok, 'Blok peringatan nama penerima tidak ditemukan');
        $this->assertStringContainsString('Baik rekening bank maupun e-wallet', $blok[0]);
        $this->assertStringContainsString('Budi Santoso', $blok[0]);
    }

    /**
     * Peringatannya berlaku untuk kedua jalur, bukan bank saja.
     *
     * E-wallet pun harus terdaftar atas nama mahasiswa sendiri, dan peringatan
     * yang hanya menyebut "rekening bank" akan terbaca seolah jalur e-wallet
     * bebas dari aturan itu.
     */
    public function test_peringatan_nama_berlaku_untuk_bank_dan_ewallet(): void
    {
        $html = $this->actingAs($this->mahasiswa('Budi Santoso'))
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<div class="alert alert-danger.*?</div>\s*</div>\s*</div>#s', $html, $blok);

        $this->assertNotEmpty($blok, 'Blok peringatan nama penerima tidak ditemukan');
        $this->assertStringContainsString('Baik rekening bank maupun e-wallet', $blok[0]);
        $this->assertStringContainsString('atas nama orang lain akan ditolak', $blok[0]);
    }

    /**
     * Peringatannya harus berada SEBELUM pilihan metode dan isiannya.
     *
     * Ia syarat yang menentukan rekening mana yang boleh ditulis, jadi
     * membacanya setelah formulir terisi sudah terlambat — mahasiswa sudah
     * merasa selesai dan tidak akan memeriksanya lagi.
     */
    public function test_peringatan_nama_berada_di_atas_isian(): void
    {
        $html = $this->actingAs($this->mahasiswa('Budi Santoso'))
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        $peringatan = strpos($html, 'Rekening harus atas nama Anda sendiri.');
        $pilihMetode = strpos($html, 'id="pilihMetode"');
        $isianBank = strpos($html, 'id="penyedia"');

        $this->assertNotFalse($peringatan, 'Peringatan nama tidak ditemukan');
        $this->assertNotFalse($pilihMetode, 'Pilihan metode tidak ditemukan');
        $this->assertNotFalse($isianBank, 'Isian bank tidak ditemukan');

        $this->assertLessThan($pilihMetode, $peringatan,
            'Peringatan nama harus muncul sebelum pilihan metode');
        $this->assertLessThan($isianBank, $peringatan,
            'Peringatan nama harus muncul sebelum isian bank');
    }

    // ---------- Log ----------

    public function test_pengajuan_tercatat_di_log(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $log = LogCashback::firstOrFail();

        $this->assertSame('diajukan', $log->aksi);
        $this->assertSame($user->id, $log->oleh_user_id);
        $this->assertNull($log->status_lama);
        $this->assertSame('menunggu', $log->status_baru);
    }

    /**
     * Validasi dan pencatatan pembayaran kini satu langkah, jadi riwayatnya
     * dua peristiwa saja: diajukan, lalu dibayar.
     */
    public function test_pengajuan_dan_pembayaran_tercatat_berurutan(): void
    {
        Storage::fake('local');

        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        $this->assertSame(['diajukan', 'dibayar'], $pengajuan->log()->pluck('aksi')->all());

        // Jejak pemeriksa ikut terisi walau tidak ada langkah verifikasi
        // tersendiri — dalam alur satu langkah, orang dan waktunya sama.
        $pengajuan->refresh();
        $this->assertSame($this->admin()->id, $pengajuan->diverifikasi_oleh);
        $this->assertSame($this->admin()->id, $pengajuan->dibayar_oleh);
        $this->assertNotNull($pengajuan->diverifikasi_pada);
    }

    /**
     * Pengajuan yang terlanjur berstatus "diverifikasi" sebelum alurnya
     * disederhanakan tetap bisa dituntaskan, bukan tertinggal menggantung.
     */
    public function test_pengajuan_lama_berstatus_diverifikasi_tetap_bisa_dibayar(): void
    {
        Storage::fake('local');

        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();
        $pengajuan->update(['status' => 'diverifikasi']);

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        $this->assertSame('dibayar', $pengajuan->fresh()->status);
    }

    /**
     * Bukti transfer yang diunggah admin harus bisa dilihat mahasiswa yang
     * mengajukan — dan hanya oleh dia.
     */
    public function test_bukti_bayar_sampai_ke_mahasiswa(): void
    {
        Storage::fake('local');

        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();


        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        // Tautannya muncul di halaman mahasiswa.
        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Bukti Transfer')
            ->assertSee(route('cashback.bukti', $pengajuan->id));

        // Dan berkasnya benar-benar bisa diunduh.
        $this->actingAs($user)
            ->get(route('cashback.bukti', $pengajuan->id))
            ->assertStatus(200);
    }

    /**
     * Bukti ditampilkan di peramban, bukan dipaksa terunduh. Mahasiswa
     * umumnya hanya ingin melihat sekilas bahwa transfernya benar.
     */
    public function test_bukti_ditampilkan_bukan_dipaksa_terunduh(): void
    {
        Storage::fake('local');

        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        $this->actingAs($user)
            ->get(route('cashback.bukti', $pengajuan->id))
            ->assertStatus(200)
            ->assertHeader('content-disposition', 'inline; filename=transfer.jpg');
    }

    public function test_bukti_tetap_bisa_diunduh_bila_diminta(): void
    {
        Storage::fake('local');

        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        $response = $this->actingAs($user)
            ->get(route('cashback.bukti', [$pengajuan->id, 'unduh' => 1]))
            ->assertStatus(200);

        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
    }

    /** Pratinjaunya muncul di halaman, bukan sekadar tautan unduhan. */
    public function test_halaman_menampilkan_pratinjau_bukti(): void
    {
        Storage::fake('local');

        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('id="bukti'.$pengajuan->id.'"', false)
            // Gambarnya ditampilkan langsung di dalam modal.
            ->assertSee('<img src="'.route('cashback.bukti', $pengajuan->id).'"', false);
    }

    public function test_jenis_berkas_bukti_dikenali(): void
    {
        $pengajuan = new PengajuanCashback(['bukti_nama' => 'transfer.JPG']);
        $this->assertTrue($pengajuan->buktiGambar());
        $this->assertFalse($pengajuan->buktiPdf());

        $pengajuan = new PengajuanCashback(['bukti_nama' => 'struk.pdf']);
        $this->assertTrue($pengajuan->buktiPdf());
        $this->assertFalse($pengajuan->buktiGambar());

        $pengajuan = new PengajuanCashback(['bukti_nama' => null]);
        $this->assertFalse($pengajuan->buktiGambar());
        $this->assertFalse($pengajuan->buktiPdf());
    }

    public function test_bukti_bayar_tidak_bisa_diunduh_mahasiswa_lain(): void
    {
        Storage::fake('local');

        $pemilik = $this->mahasiswa();
        $this->actingAs($pemilik)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image('transfer.jpg'),
            ]);

        $orangLain = User::factory()->create(['role' => 'mahasiswa', 'nim' => '2205555555', 'email' => null]);

        $this->actingAs($orangLain)
            ->get(route('cashback.bukti', $pengajuan->id))
            ->assertStatus(403);
    }

    public function test_bayar_wajib_melampirkan_bukti(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();


        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [])
            ->assertSessionHasErrors('bukti');

        // Tanpa bukti, pengajuan tetap menunggu — tidak boleh terlanjur
        // ditandai dibayar.
        $this->assertSame('menunggu', $pengajuan->fresh()->status);
    }

    public function test_penolakan_mencatat_alasannya(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->patch(route('admin.cashback.tolak', $pengajuan), [
                'catatan_admin' => 'Nama GoPay tidak cocok dengan nama mahasiswa.',
            ]);

        $log = $pengajuan->log()->where('aksi', 'ditolak')->firstOrFail();

        $this->assertSame('menunggu', $log->status_lama);
        $this->assertSame('ditolak', $log->status_baru);
        $this->assertStringContainsString('Nama GoPay tidak cocok', $log->catatan);
        $this->assertSame($this->admin()->id, $log->oleh_user_id);
    }

    public function test_alasan_penolakan_wajib_diisi(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->patch(route('admin.cashback.tolak', $pengajuan), ['catatan_admin' => ''])
            ->assertSessionHasErrors('catatan_admin');

        $this->assertSame('menunggu', $pengajuan->fresh()->status);
    }

    /**
     * Pembatalan dulu menghapus barisnya, yang membuat lognya ikut terhapus
     * lewat cascade — justru peristiwa yang ingin dicatat yang hilang.
     */
    public function test_pembatalan_menyimpan_riwayat_bukan_menghapusnya(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($user)->delete(route('cashback.batal', $pengajuan));

        $this->assertDatabaseCount('pengajuan_cashback', 1);
        $this->assertSame('dibatalkan', $pengajuan->fresh()->status);
        $this->assertSame(['diajukan', 'dibatalkan'], $pengajuan->log()->pluck('aksi')->all());
    }

    public function test_pembatalan_tidak_mengunci_pengajuan_berikutnya(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $this->actingAs($user)->delete(route('cashback.batal', PengajuanCashback::firstOrFail()));

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->data())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pengajuan_cashback', 2);
    }

    public function test_log_ikut_terhapus_saat_pengajuannya_dihapus(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $this->assertDatabaseCount('log_cashback', 1);

        PengajuanCashback::firstOrFail()->delete();

        $this->assertDatabaseCount('log_cashback', 0);
    }

    /** Log tidak boleh punya updated_at: barisnya tidak pernah diubah. */
    public function test_log_bersifat_tambah_saja(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $log = LogCashback::firstOrFail();

        $this->assertNotNull($log->created_at);
        $this->assertNull(LogCashback::UPDATED_AT);
    }

    // ---------- Bukti bayar di sisi admin ----------

    /** Membuat satu pengajuan yang sudah dibayar beserta buktinya. */
    protected function sudahDibayar(string $namaBukti = 'transfer.jpg'): PengajuanCashback
    {
        Storage::fake('local');

        $this->actingAs($this->mahasiswa())->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bayar', $pengajuan), [
                'bukti' => UploadedFile::fake()->image($namaBukti),
            ]);

        return $pengajuan->fresh();
    }

    /**
     * Tombol "Bukti" di panel admin dulu selalu mengunduh. Admin yang hanya
     * ingin memastikan bukti mana yang terlampir jadi harus membuka folder
     * unduhan, dan tiap pemeriksaan meninggalkan satu salinan lagi di sana.
     */
    public function test_admin_melihat_bukti_tanpa_mengunduhnya(): void
    {
        $pengajuan = $this->sudahDibayar();

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.bukti', $pengajuan->id))
            ->assertStatus(200)
            ->assertHeader('content-disposition', 'inline; filename=transfer.jpg');
    }

    public function test_admin_tetap_bisa_mengunduh_bila_diminta(): void
    {
        $pengajuan = $this->sudahDibayar();

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.bukti', [$pengajuan->id, 'unduh' => 1]))
            ->assertStatus(200)
            ->assertHeader('content-disposition', 'attachment; filename=transfer.jpg');
    }

    public function test_panel_admin_menampilkan_pratinjau_bukti(): void
    {
        $pengajuan = $this->sudahDibayar();

        $this->actingAs($this->admin())
            ->get(route('admin.cashback.index', ['status' => 'dibayar']))
            ->assertStatus(200)
            ->assertSee('id="lihatBukti'.$pengajuan->id.'"', false)
            // Gambarnya ditampilkan dari rute pratinjau, bukan rute unduhan.
            ->assertSee('src="'.route('admin.cashback.bukti', $pengajuan->id).'"', false);
    }

    // ---------- Mengganti bukti yang salah unggah ----------

    public function test_bukti_bisa_diganti(): void
    {
        $pengajuan = $this->sudahDibayar('salah.jpg');
        $lama = $pengajuan->bukti_path;

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('benar.jpg'),
                'alasan' => 'Berkas sebelumnya tertukar dengan pengajuan lain',
            ])
            ->assertSessionHasNoErrors();

        $baru = $pengajuan->fresh();

        $this->assertSame('benar.jpg', $baru->bukti_nama);
        $this->assertNotSame($lama, $baru->bukti_path);

        Storage::disk('local')->assertExists($baru->bukti_path);

        // Berkas lamanya TETAP ada.
        //
        // Semula ia dihapus, dengan alasan supaya penyimpanan tidak terisi
        // berkas yang tidak dirujuk apa pun. Alasan itu salah menimbang: yang
        // terhapus justru berkas yang paling perlu diperiksa kalau
        // penggantiannya yang dipersoalkan, dan tanpa berkas itu seorang admin
        // bisa menukar bukti asli tanpa meninggalkan jejak yang bisa dibantah.
        //
        // Ia pun bukan berkas yatim: baris log peristiwa sebelumnya masih
        // menunjuknya, dan halaman Log Cashback tetap bisa membukanya.
        Storage::disk('local')->assertExists($lama);
    }

    /** Statusnya tidak berubah: yang keliru hanya berkasnya. */
    public function test_mengganti_bukti_tidak_mengubah_status_pembayaran(): void
    {
        $pengajuan = $this->sudahDibayar();
        $dibayarPada = $pengajuan->dibayar_pada;

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('benar.jpg'),
                'alasan' => 'Salah unggah',
            ]);

        $baru = $pengajuan->fresh();

        $this->assertSame('dibayar', $baru->status);
        $this->assertSame($dibayarPada->toDateTimeString(), $baru->dibayar_pada->toDateTimeString());
    }

    /**
     * Penggantian mengubah catatan pembayaran yang sudah dianggap selesai,
     * jadi alasannya harus tercatat — kalau tidak, yang membacanya nanti
     * hanya melihat berkasnya berganti entah kenapa.
     */
    public function test_penggantian_bukti_tercatat_di_log_beserta_alasannya(): void
    {
        $pengajuan = $this->sudahDibayar('salah.jpg');

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('benar.jpg'),
                'alasan' => 'Tertukar dengan pengajuan lain',
            ]);

        $log = LogCashback::where('aksi', 'bukti_diganti')->firstOrFail();

        $this->assertSame($this->admin()->id, $log->oleh_user_id);
        $this->assertStringContainsString('salah.jpg', $log->catatan);
        $this->assertStringContainsString('benar.jpg', $log->catatan);
        $this->assertStringContainsString('Tertukar dengan pengajuan lain', $log->catatan);
    }

    public function test_alasan_penggantian_wajib_diisi(): void
    {
        $pengajuan = $this->sudahDibayar('salah.jpg');

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('benar.jpg'),
            ])
            ->assertSessionHasErrors('alasan');

        $this->assertSame('salah.jpg', $pengajuan->fresh()->bukti_nama);
    }

    public function test_bukti_wajib_dilampirkan_saat_mengganti(): void
    {
        $pengajuan = $this->sudahDibayar('salah.jpg');

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'alasan' => 'Salah unggah',
            ])
            ->assertSessionHasErrors('bukti');

        $this->assertSame('salah.jpg', $pengajuan->fresh()->bukti_nama);
    }

    /**
     * Pengajuan yang belum dibayar belum punya bukti untuk diganti. Tanpa
     * penjagaan ini, "mengganti" akan menyelundupkan bukti ke pengajuan yang
     * masih menunggu tanpa pernah melewati langkah validasi.
     */
    public function test_bukti_tidak_bisa_diganti_sebelum_dibayar(): void
    {
        Storage::fake('local');

        $this->actingAs($this->mahasiswa())->post(route('cashback.store'), $this->data());

        $pengajuan = PengajuanCashback::firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('benar.jpg'),
                'alasan' => 'Coba-coba',
            ])
            ->assertSessionHas('error', fn ($p) => str_contains($p, 'sudah ditandai dibayar'));

        $segar = $pengajuan->fresh();

        $this->assertSame('menunggu', $segar->status);
        $this->assertNull($segar->bukti_path);
    }

    /**
     * Mahasiswa tidak boleh mengganti bukti pembayaran.
     *
     * Diarahkan ke profilnya, bukan 403 buntu: mahasiswa memakai login yang
     * sama dengan admin, jadi yang sampai ke sini umumnya tersesat, bukan
     * sedang menyusup.
     */
    public function test_mahasiswa_tidak_bisa_mengganti_bukti(): void
    {
        $pengajuan = $this->sudahDibayar('transfer.jpg');

        $this->actingAs($this->mahasiswa())
            ->post(route('admin.cashback.bukti.ganti', $pengajuan->id), [
                'bukti' => UploadedFile::fake()->image('palsu.jpg'),
                'alasan' => 'Coba-coba',
            ])
            ->assertRedirect(route('profil.edit'));

        $this->assertSame('transfer.jpg', $pengajuan->fresh()->bukti_nama);
    }

    // ---------- Laporan dana belum masuk ----------

    /**
     * Status "dibayar" hanya berarti admin sudah mentransfer dan melampirkan
     * buktinya — bukan jaminan uangnya sampai. Tanpa jalur ini mahasiswa yang
     * dananya tidak datang tidak punya tempat mengadu, dan hanya melihat
     * pengajuannya tertulis "sudah dibayar".
     */
    public function test_mahasiswa_bisa_melapor_setelah_ditandai_dibayar(): void
    {
        $pengajuan = $this->sudahDibayar();

        $this->actingAs($pengajuan->user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Dana Belum Masuk')
            ->assertSee('id="lapor'.$pengajuan->id.'"', false)
            ->assertSee('wa.me/'.config('kontak.cashback.wa'), false);
    }

    /** Pengajuan yang belum dibayar belum punya apa-apa untuk dilaporkan. */
    public function test_tidak_ada_tombol_lapor_sebelum_dibayar(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->data());

        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertDontSee('Dana Belum Masuk')
            ->assertDontSee('wa.me', false);
    }

    /**
     * Pesannya memuat identitas dan rincian tujuan transfer, supaya admin bisa
     * langsung mencocokkannya dengan bukti transfer tanpa bertanya balik
     * rekening mana yang dimaksud.
     */
    public function test_pesan_laporan_memuat_identitas_dan_rincian_transfer(): void
    {
        $pengajuan = $this->sudahDibayar();

        $pesan = rawurldecode(parse_url($pengajuan->tautanLaporanWa(), PHP_URL_QUERY));

        $this->assertStringContainsString('saya Budi Santoso', $pesan);
        $this->assertStringContainsString('NIM '.$pengajuan->user->nim, $pesan);
        $this->assertStringContainsString('prodi Akuntansi', $pesan);
        $this->assertStringContainsString($pengajuan->jumlah_rupiah, $pesan);
        $this->assertStringContainsString($pengajuan->tahunAjar->label, $pesan);
        $this->assertStringContainsString('belum masuk', $pesan);

        // Rincian tujuannya ikut, lengkap dengan jenis nomornya.
        $this->assertStringContainsString($pengajuan->penyedia, $pesan);
        $this->assertStringContainsString($pengajuan->nomor, $pesan);
        $this->assertStringContainsString($pengajuan->atas_nama, $pesan);
        $this->assertStringContainsString($pengajuan->metodeLabel(), $pesan);

        // Nomornya dari config, bukan ditulis langsung di kode.
        $this->assertStringStartsWith(
            'https://wa.me/'.config('kontak.cashback.wa'),
            $pengajuan->tautanLaporanWa()
        );
    }

    /**
     * Laporan diarahkan ke nomor pembayaran, bukan nomor CS: aduan ini perlu
     * ditangani orang yang memegang pembayaran dan bisa memeriksa bukti
     * transfernya.
     */
    public function test_laporan_memakai_nomor_pembayaran_bukan_cs(): void
    {
        $pengajuan = $this->sudahDibayar();

        $this->assertStringNotContainsString(
            config('kontak.cs.wa'),
            $pengajuan->tautanLaporanWa()
        );
    }

    /**
     * Modalnya menahan sebentar dengan daftar periksa, tidak langsung melempar
     * ke WhatsApp: transfer antarbank kerap baru terlihat beberapa jam
     * kemudian, dan aduan yang terburu-buru hanya menyita waktu admin untuk
     * sesuatu yang sebenarnya sedang berjalan.
     */
    public function test_modal_laporan_mengingatkan_memeriksa_mutasi_dulu(): void
    {
        $pengajuan = $this->sudahDibayar();

        $html = $this->actingAs($pengajuan->user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<div class="modal fade" id="lapor'.$pengajuan->id.'".*?</div>\s*</div>\s*</div>#s', $html, $modal);

        $this->assertNotEmpty($modal, 'Modal laporan tidak ditemukan');
        $this->assertStringContainsString('Sebelum melapor', $modal[0]);
        $this->assertStringContainsString('beberapa jam kemudian', $modal[0]);
        $this->assertStringContainsString('Mutasi sudah diperiksa', $modal[0]);
    }

    // ---------- Jenis nomor di panel admin ----------

    /**
     * Nomor rekening dan nomor telepon sama-sama deretan angka, jadi kalau
     * jenisnya tidak disebut, admin bisa mentransfer ke jalur yang keliru.
     * Mahal sekali salahnya: uangnya sudah telanjur pindah.
     *
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function jalurPencairan(): array
    {
        return [
            'bank' => [
                ['metode' => 'bank', 'penyedia' => 'BCA', 'nomor' => '1234567890'],
                'Transfer Bank',
                'Nomor Rekening',
            ],
            'e-wallet' => [
                ['metode' => 'ewallet', 'penyedia_ewallet' => 'DANA', 'nomor' => '081234567890'],
                'E-Wallet',
                'Nomor Telepon',
            ],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('jalurPencairan')]
    public function test_panel_admin_menyebut_jalur_dan_jenis_nomornya(
        array $kiriman,
        string $metode,
        string $jenisNomor,
    ): void {
        $this->actingAs($this->mahasiswa())
            ->post(route('cashback.store'), $kiriman)
            ->assertSessionHasNoErrors();

        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->getContent();

        // Diperiksa di dalam sel tujuannya, bukan di seluruh halaman: kata
        // "Transfer Bank" juga muncul di tempat lain, sehingga asersi selebar
        // halaman bisa lolos tanpa sel ini menyebut apa pun.
        preg_match('#<td class="small">.*?</td>#s', $html, $sel);

        $this->assertNotEmpty($sel, 'Sel tujuan transfer tidak ditemukan');
        $this->assertStringContainsString($metode, $sel[0]);
        $this->assertStringContainsString($jenisNomor, $sel[0]);
        $this->assertStringContainsString($kiriman['nomor'], $sel[0]);
    }

    /**
     * Modal validasi adalah layar tempat transfernya benar-benar dikerjakan,
     * jadi keterangannya tidak boleh lebih miskin daripada baris daftarnya.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('jalurPencairan')]
    public function test_modal_validasi_menyebut_jalur_dan_jenis_nomornya(
        array $kiriman,
        string $metode,
        string $jenisNomor,
    ): void {
        $this->actingAs($this->mahasiswa())->post(route('cashback.store'), $kiriman);

        $pengajuan = PengajuanCashback::firstOrFail();

        $html = $this->actingAs($this->admin())
            ->get(route('admin.cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<div class="modal fade" id="bayar'.$pengajuan->id.'".*?</div>\s*</div>\s*</div>#s', $html, $modal);

        $this->assertNotEmpty($modal, 'Modal validasi tidak ditemukan');
        $this->assertStringContainsString($metode, $modal[0]);
        $this->assertStringContainsString($jenisNomor, $modal[0]);
        $this->assertStringContainsString($kiriman['nomor'], $modal[0]);
    }
}

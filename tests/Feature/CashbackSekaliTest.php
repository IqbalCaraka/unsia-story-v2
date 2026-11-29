<?php

namespace Tests\Feature;

use App\Models\PengajuanCashback;
use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cashback adalah manfaat sekali seumur, bukan per periode: ia melekat pada
 * pemakaian kode referal saat mendaftar, dan itu terjadi satu kali.
 *
 * Sebelumnya pembatasannya per periode, sehingga mahasiswa yang klaimnya sudah
 * disetujui di satu periode masih bisa mengajukan lagi di periode berikutnya.
 */
class CashbackSekaliTest extends TestCase
{
    use RefreshDatabase;

    protected TahunAjar $ganjil;
    protected TahunAjar $genap;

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

    /** Penghitung agar tiap mahasiswa uji punya NIM sendiri. */
    protected int $urutan = 0;

    protected function mahasiswa(): User
    {
        $this->urutan++;

        return User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => 'Budi',
            // firstOrCreate, bukan create: nama_prodi punya indeks unique,
            // sehingga pemanggilan kedua akan ditolak.
            'nim' => '220000000'.$this->urutan,
            'email' => null,
            'prodi_id' => Prodi::firstOrCreate(['nama_prodi' => 'Akuntansi'])->id,
            'tahun_ajar_id' => $this->ganjil->id,
        ]);
    }

    protected function dataPengajuan(TahunAjar $periode): array
    {
        return [
            'tahun_ajar_id' => $periode->id,
            'metode' => 'bank',
            'penyedia' => 'BCA',
            'nomor' => '1234567890',
            // Hanya dibutuhkan oleh tes yang memanggil PengajuanCashback::create()
            // langsung, karena kolomnya wajib. Pada pengiriman form nilainya
            // diabaikan — lihat LogCashbackTest::test_nama_penerima_diambil_dari_data_mahasiswa.
            'atas_nama' => 'Budi',
        ];
    }

    public function test_mahasiswa_yang_belum_pernah_bisa_mengajukan(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertRedirect(route('cashback.index'));

        $this->assertDatabaseHas('pengajuan_cashback', [
            'user_id' => $user->id,
            'status' => 'menunggu',
        ]);
    }

    public function test_tidak_bisa_mengajukan_lagi_saat_masih_diproses(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), $this->dataPengajuan($this->ganjil));

        // Periode berbeda pun tetap ditahan.
        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->genap))
            ->assertSessionHas('error', fn ($p) => str_contains($p, 'sedang diproses'));

        $this->assertSame(1, PengajuanCashback::where('user_id', $user->id)->count());
    }

    /**
     * Inti permintaannya: sekali disetujui, fitur terkunci — termasuk untuk
     * periode lain yang cashback-nya terbuka.
     */
    public function test_terkunci_setelah_klaim_disetujui(): void
    {
        $user = $this->mahasiswa();

        PengajuanCashback::create($this->dataPengajuan($this->ganjil) + [
            'user_id' => $user->id,
            'jumlah' => 100000,
            'status' => 'diverifikasi',
        ]);

        // Pesannya ikut diperiksa: ia membedakan "sudah disetujui" dari
        // "sedang diproses", dan itu satu-satunya hal yang membedakan kedua
        // pemeriksaan di controller.
        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->genap))
            ->assertSessionHas('error', fn ($p) => str_contains($p, 'sudah disetujui'));

        $this->assertSame(1, PengajuanCashback::where('user_id', $user->id)->count());
    }

    public function test_terkunci_juga_setelah_dibayar(): void
    {
        $user = $this->mahasiswa();

        PengajuanCashback::create($this->dataPengajuan($this->ganjil) + [
            'user_id' => $user->id,
            'jumlah' => 100000,
            'status' => 'dibayar',
        ]);

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->genap))
            ->assertSessionHas('error', fn ($p) => str_contains($p, 'sudah disetujui'));

        $this->assertSame(1, PengajuanCashback::where('user_id', $user->id)->count());
    }

    /**
     * Klaim yang ditolak bukan klaim yang disetujui, jadi tidak mengunci.
     */
    public function test_klaim_yang_ditolak_tidak_mengunci(): void
    {
        $user = $this->mahasiswa();

        PengajuanCashback::create($this->dataPengajuan($this->ganjil) + [
            'user_id' => $user->id,
            'jumlah' => 100000,
            'status' => 'ditolak',
        ]);

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('cashback.index'));

        $this->assertSame(2, PengajuanCashback::where('user_id', $user->id)->count());
    }

    public function test_halaman_menyembunyikan_formulir_saat_terkunci(): void
    {
        $user = $this->mahasiswa();

        PengajuanCashback::create($this->dataPengajuan($this->ganjil) + [
            'user_id' => $user->id,
            'jumlah' => 100000,
            'status' => 'dibayar',
        ]);

        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Cashback Anda sudah disetujui')
            // Formulirnya tidak ditampilkan, bukan hanya ditolak saat dikirim.
            ->assertDontSee('name="nomor"', false);
    }

    public function test_halaman_memberi_tahu_saat_masih_diproses(): void
    {
        $user = $this->mahasiswa();

        PengajuanCashback::create($this->dataPengajuan($this->ganjil) + [
            'user_id' => $user->id,
            'jumlah' => 100000,
            'status' => 'menunggu',
        ]);

        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('sedang diproses')
            ->assertDontSee('name="nomor"', false);
    }

    public function test_formulir_tampil_untuk_yang_belum_pernah(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('name="nomor"', false);
    }

    /**
     * Periode diambil dari data pendaftaran mahasiswa, bukan dari kiriman
     * form. Mahasiswa tidak perlu — dan tidak bisa — memilihnya sendiri.
     */
    public function test_periode_diambil_dari_data_mahasiswa(): void
    {
        $user = $this->mahasiswa(); // terdaftar di periode ganjil

        // Sengaja mengirim periode lain; harus diabaikan.
        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->genap))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $this->ganjil->id,
            PengajuanCashback::where('user_id', $user->id)->value('tahun_ajar_id'),
            'Periode harus mengikuti data mahasiswa, bukan isian form'
        );
    }

    public function test_mahasiswa_tanpa_tahun_ajar_tidak_bisa_mengajukan(): void
    {
        $user = $this->mahasiswa();
        $user->forceFill(['tahun_ajar_id' => null])->save();

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertSessionHas('error', fn ($p) => str_contains($p, 'tahun ajar'));

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    public function test_periode_yang_cashbacknya_tertutup_ditolak(): void
    {
        $tertutup = TahunAjar::create([
            'tahun_ajar' => '2025/2026', 'ganjil_genap' => 'ganjil', 'nominal_cashback' => 0,
        ]);

        $user = $this->mahasiswa();
        $user->forceFill(['tahun_ajar_id' => $tertutup->id])->save();

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertSessionHas('error', fn ($p) => str_contains($p, 'belum dibuka'));

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    public function test_halaman_menampilkan_periode_tanpa_dropdown(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee($this->ganjil->label)
            // Tidak ada lagi pilihan periode yang bisa diutak-atik.
            ->assertDontSee('name="tahun_ajar_id"', false);
    }

    /**
     * Nama bank diisi bebas, tidak dipilih dari daftar tertutup.
     *
     * Bank di Indonesia ada ratusan termasuk BPD dan bank daerah; daftar
     * tertutup pasti ketinggalan, dan mahasiswa yang banknya tidak tercantum
     * lalu tidak bisa mengajukan sama sekali.
     */
    public function test_nama_bank_diisi_bebas(): void
    {
        $bank = ['BCA', 'Mandiri', 'Bank Jateng', 'BPD Kalimantan Barat', 'Seabank'];

        foreach ($bank as $nama) {
            $user = $this->mahasiswa();

            $this->actingAs($user)
                ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['penyedia' => $nama]))
                ->assertSessionHasNoErrors();

            $this->assertSame($nama, PengajuanCashback::where('user_id', $user->id)->value('penyedia'));
        }

        $this->assertSame(count($bank), PengajuanCashback::count());
    }

    public function test_nama_bank_wajib_diisi(): void
    {
        foreach (['', '   '] as $kosong) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge(
                    $this->dataPengajuan($this->ganjil),
                    ['penyedia' => $kosong]
                ))
                ->assertSessionHasErrors('penyedia');
        }

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    /**
     * Metode tidak lagi ditanyakan ke mahasiswa, jadi kiriman form apa pun
     * tidak boleh mengubahnya. Nilai 'ewallet' masih sah di kolomnya karena
     * pengajuan lama memakainya, jadi penjagaan ini tidak boleh diandalkan
     * pada batasan enum di basis data.
     */
    public function test_metode_selalu_bank(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['metode' => 'ewallet']))
            ->assertSessionHasNoErrors();

        $this->assertSame('bank', PengajuanCashback::where('user_id', $user->id)->value('metode'));
    }

    public function test_halaman_menanyakan_bank_bukan_metode_atau_ewallet(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertDontSee('name="metode"', false)
            ->assertSee('Nama Bank')
            ->assertSee('Nomor Rekening')
            // Peninggalan masa pencairan lewat e-wallet tidak boleh tersisa.
            ->assertDontSee('E-Wallet')
            ->assertDontSee('GoPay')
            ->assertDontSee('ShopeePay');
    }

    /**
     * Mahasiswa harus tahu bahwa yang masuk ke rekeningnya lebih kecil dari
     * nominal cashback, karena biaya transfer dipotong dari jumlah itu.
     */
    public function test_pemberitahuan_biaya_transfer_memakai_nominal_periode(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Biaya transfer ditanggung penerima')
            ->getContent();

        // Diperiksa DI DALAM blok pemberitahuannya, bukan di seluruh halaman.
        // Nominal yang sama juga tampil di kotak Periode, sehingga asersi
        // selebar halaman sempat lolos meski angkanya dipatok tetap.
        preg_match('#<div class="alert alert-warning.*?</div>\s*</div>#s', $html, $blok);

        $this->assertNotEmpty($blok, 'Blok pemberitahuan biaya transfer tidak ditemukan');

        $this->assertStringContainsString(
            $this->ganjil->nominal_rupiah,
            $blok[0],
            'Pemberitahuan harus menyebut nominal periode, bukan angka tetap'
        );
    }

    public function test_pesan_setelah_mengajukan_mengingatkan_biaya_transfer(): void
    {
        $this->actingAs($this->mahasiswa())
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertSessionHas('success', fn ($p) => str_contains($p, 'biaya transfer ditanggung penerima')
                && str_contains($p, $this->ganjil->nominal_rupiah));
    }

    /** Nomor rekening hanya angka. */
    public function test_nomor_dengan_huruf_atau_tanda_ditolak(): void
    {
        foreach (['12abc3456', '1234/5678/9', 'satu2345678', '1234#5678', '12 34 ab'] as $nomor) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['nomor' => $nomor]))
                ->assertSessionHasErrors('nomor');
        }

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    /**
     * Pemisah ditolak, bukan dibersihkan diam-diam.
     *
     * Sebelumnya spasi dan tanda hubung dirapikan sendiri oleh server. Itu
     * membuat aturannya bercabang: nomor yang sama bisa diterima atau ditolak
     * tergantung dari mana ia masuk. Sekarang aturannya satu — angka saja —
     * dan penyaring di formulir yang menjaga agar mahasiswa tidak sampai
     * tertolak karena menempel nomor dari aplikasi banknya.
     */
    public function test_nomor_dengan_pemisah_ditolak(): void
    {
        foreach (['123-456-7890', '1234 5678 90', '1234.5678.90', '(123) 4567890'] as $nomor) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['nomor' => $nomor]))
                ->assertSessionHasErrors('nomor');
        }

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    /** Alasan penolakannya harus jelas, bukan cuma "format salah". */
    public function test_pesan_galat_nomor_menyebut_larangan_pemisah(): void
    {
        $this->actingAs($this->mahasiswa())
            ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['nomor' => '123-456-7890']))
            ->assertInvalid(['nomor' => 'Jangan dipisah dengan spasi atau tanda hubung.']);
    }

    /** Formulirnya memberi tahu aturan itu sebelum mahasiswa salah isi. */
    public function test_formulir_memberi_tahu_larangan_pemisah(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Jangan dipisah dengan spasi');
    }

    /**
     * Penyaring di formulir jadi penting sejak server tidak lagi merapikan
     * pemisah: ia yang membuang spasi dan tanda hubung saat nomor ditempel
     * dari aplikasi bank, sehingga mahasiswa tidak tertolak karena hal itu.
     *
     * Diperiksa pada isian nomornya sendiri, bukan sekadar ada di halaman.
     */
    public function test_isian_nomor_memakai_penyaring_angka(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<input[^>]*id="nomor"[^>]*>#s', $html, $isian);

        $this->assertNotEmpty($isian, 'Isian nomor rekening tidak ditemukan');
        $this->assertStringContainsString('data-hanya-angka', $isian[0]);
        $this->assertStringContainsString('inputmode="numeric"', $isian[0]);
    }

    /**
     * Batas bawahnya 6 digit, bukan 8 seperti aturan nomor HP sebelumnya:
     * sebagian bank daerah memakai nomor rekening yang lebih pendek, dan
     * nomor yang sah tidak boleh ikut tertolak.
     */
    public function test_nomor_terlalu_pendek_atau_panjang_ditolak(): void
    {
        foreach (['12345', str_repeat('8', 21)] as $nomor) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['nomor' => $nomor]))
                ->assertSessionHasErrors('nomor');
        }
    }

    /**
     * Konfirmasi memakai modal, bukan dialog bawaan peramban. Dialog bawaan
     * tidak bisa diatur tampilannya dan memotong teks panjang di sebagian
     * peramban — padahal isinya menyangkut jumlah uang yang diterima.
     */
    public function test_konfirmasi_memakai_modal_bukan_dialog_peramban(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('id="konfirmasiCashback"', false)
            ->assertSee('Konfirmasi Pengajuan Cashback')
            ->getContent();

        $this->assertStringNotContainsString('confirm(', $html,
            'Masih ada dialog bawaan peramban di halaman cashback');
    }

    /**
     * Pembatalan juga memakai modal. Pemeriksaan di atas sempat tidak
     * menangkapnya karena mahasiswa ujinya belum punya pengajuan sama sekali,
     * sehingga tombol Batalkan tidak ikut dirender.
     */
    public function test_pembatalan_juga_memakai_modal(): void
    {
        $user = $this->mahasiswa();
        $this->actingAs($user)->post(route('cashback.store'), $this->dataPengajuan($this->ganjil));

        $pengajuan = PengajuanCashback::firstOrFail();

        $html = $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('id="batal'.$pengajuan->id.'"', false)
            ->assertSee('Batalkan Pengajuan?')
            ->getContent();

        $this->assertStringNotContainsString('confirm(', $html);
    }

    /**
     * Tombol kirim di dalam modal menunjuk ke form lewat atribut form,
     * sehingga modalnya boleh diletakkan di luar form itu.
     */
    public function test_tombol_modal_terhubung_ke_formulir(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertSee('id="formCashback"', false)
            ->assertSee('form="formCashback"', false);
    }

    public function test_downline_dan_admin_tidak_bisa_mengajukan(): void
    {
        foreach (['downline', 'admin', 'superadmin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
                ->assertStatus(403);
        }
    }
}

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
     * Bank dipilih dari daftar. Yang diminta harus tercakup — itu bank yang
     * dipakai hampir semua mahasiswa.
     */
    public function test_bank_besar_tercakup_dan_bisa_dipilih(): void
    {
        $wajib = ['Mandiri', 'BRI', 'BCA', 'BNI', 'BTN', 'BSI'];

        foreach ($wajib as $nama) {
            $this->assertContains($nama, PengajuanCashback::daftarBank(),
                "Bank \"{$nama}\" harus ada di daftar");

            $user = $this->mahasiswa();

            $this->actingAs($user)
                ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), ['penyedia' => $nama]))
                ->assertSessionHasNoErrors();

            $this->assertSame($nama, PengajuanCashback::where('user_id', $user->id)->value('penyedia'));
        }
    }

    /**
     * Daftar untuk validasi diturunkan dari daftar yang sama dengan
     * dropdown-nya. Dua daftar kembar pasti berbeda suatu saat, dan akibatnya
     * mahasiswa memilih bank yang justru ditolak servernya sendiri.
     */
    public function test_setiap_pilihan_di_dropdown_diterima_server(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<select[^>]*id="penyedia".*?</select>#s', $html, $pilihan);
        $this->assertNotEmpty($pilihan, 'Dropdown bank tidak ditemukan');

        preg_match_all('#<option value="([^"]+)"#', $pilihan[0], $cocok);

        $diterima = array_merge(PengajuanCashback::daftarBank(), [PengajuanCashback::bankLainnya()]);

        $this->assertNotEmpty($cocok[1]);

        foreach ($cocok[1] as $nilai) {
            $this->assertContains(html_entity_decode($nilai), $diterima,
                "Pilihan \"{$nilai}\" ada di dropdown tetapi tidak diterima server");
        }
    }

    /**
     * Daftarnya rata, tanpa pengelompokan, dan urutannya mengikuti config
     * apa adanya. Urutan itu disengaja — bank yang banyak dipakai di atas —
     * jadi kalau Blade mengurutkannya sendiri (alfabetis, misalnya) maksud
     * config jadi sia-sia tanpa ada yang sadar.
     */
    public function test_urutan_dropdown_mengikuti_config_tanpa_pengelompokan(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertDontSee('<optgroup', false)
            ->getContent();

        preg_match('#<select[^>]*id="penyedia".*?</select>#s', $html, $pilihan);
        preg_match_all('#<option value="([^"]*)"#', $pilihan[0], $cocok);

        $nilai = array_map('html_entity_decode', $cocok[1]);

        $this->assertSame(
            array_merge([''], PengajuanCashback::daftarBank(), [PengajuanCashback::bankLainnya()]),
            $nilai,
            'Urutan pilihan harus sama dengan config/bank.php, diawali pilihan kosong'
        );
    }

    /**
     * Daftarnya panjang, jadi dropdown-nya bisa dicari.
     *
     * Yang diperiksa hanya sambungannya: <select> berada di dalam wadah
     * bertanda, dan skrip pencariannya ikut terkirim. Perilaku pencariannya
     * sendiri berjalan di peramban dan tidak terjangkau tes ini — tetapi
     * kalau tandanya hilang, skripnya tidak akan menemukan apa pun dan
     * dropdown-nya diam-diam kembali menjadi dropdown biasa.
     */
    public function test_dropdown_bank_disiapkan_untuk_pencarian(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('data-cari-dropdown', false)
            ->getContent();

        preg_match('#<div[^>]*data-cari-dropdown[^>]*>.*?</div>\s*</div>#s', $html, $wadah);

        $this->assertNotEmpty($wadah, 'Wadah dropdown pencarian tidak ditemukan');
        $this->assertStringContainsString('id="penyedia"', $wadah[0],
            'Dropdown bank harus berada di dalam wadah pencariannya');

        $this->assertStringContainsString("querySelectorAll('[data-cari-dropdown]')", $html,
            'Skrip pencarian dropdown tidak ikut terkirim');
    }

    /**
     * <select> aslinya tetap kolom yang terkirim, bukan diganti kotak teks.
     * Dengan begitu formulirnya tetap utuh saat JavaScript gagal dimuat —
     * yang tampil dropdown biasa, bukan formulir yang tidak bisa diisi.
     */
    public function test_dropdown_tetap_berfungsi_tanpa_javascript(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('<select class="form-select ', false)
            ->assertSee('id="penyedia" name="penyedia" required', false);
    }

    public function test_bank_di_luar_daftar_ditolak(): void
    {
        foreach (['', '   ', 'Bank Antah Berantah', 'GoPay'] as $penyedia) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge(
                    $this->dataPengajuan($this->ganjil),
                    ['penyedia' => $penyedia]
                ))
                ->assertSessionHasErrors('penyedia');
        }

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    /**
     * Daftar bank mustahil lengkap selamanya, jadi ada pilihan terakhir untuk
     * mengetik sendiri. Tanpa itu mahasiswa yang banknya belum tercantum tidak
     * bisa mengajukan sama sekali.
     */
    public function test_bank_lainnya_boleh_ditulis_sendiri(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), [
                'penyedia' => PengajuanCashback::bankLainnya(),
                'penyedia_lain' => 'Bank Sahabat Sampoerna',
            ]))
            ->assertSessionHasNoErrors();

        // Yang tersimpan nama bank sebenarnya, bukan penandanya: admin membaca
        // kolom ini saat mentransfer, dan "Bank lainnya" tidak memberitahunya
        // harus mentransfer ke mana.
        $this->assertSame(
            'Bank Sahabat Sampoerna',
            PengajuanCashback::where('user_id', $user->id)->value('penyedia')
        );
    }

    public function test_bank_lainnya_tanpa_nama_ditolak(): void
    {
        foreach (['', '   '] as $kosong) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), [
                    'penyedia' => PengajuanCashback::bankLainnya(),
                    'penyedia_lain' => $kosong,
                ]))
                ->assertSessionHasErrors('penyedia_lain');
        }

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    /**
     * Isian bebasnya hanya berlaku untuk "Bank lainnya". Kalau ia tetap
     * dipakai saat bank dipilih dari daftar, mahasiswa bisa memilih BCA
     * sementara yang tersimpan nama lain sama sekali.
     */
    public function test_nama_bebas_diabaikan_saat_bank_dipilih_dari_daftar(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), [
                'penyedia' => 'BCA',
                'penyedia_lain' => 'Bank Palsu',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('BCA', PengajuanCashback::where('user_id', $user->id)->value('penyedia'));
    }

    /** Kolom penyedia_lain tidak ada di tabel; ia hanya isian formulir. */
    public function test_penyedia_lain_tidak_ikut_tersimpan(): void
    {
        $this->actingAs($this->mahasiswa())
            ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), [
                'penyedia' => PengajuanCashback::bankLainnya(),
                'penyedia_lain' => 'Bank Sahabat Sampoerna',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNotContains('penyedia_lain',
            array_keys(PengajuanCashback::first()->getAttributes()));
    }

    // ---------- Jalur pencairan: bank atau e-wallet ----------

    public function test_jalur_bank_tersimpan_sebagai_bank(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertSessionHasNoErrors();

        $this->assertSame('bank', PengajuanCashback::where('user_id', $user->id)->value('metode'));
    }

    /**
     * Inti permintaannya: jalurnya ditandai di basis data, supaya admin tahu
     * siapa yang mengajukan lewat e-wallet. Tanpa penanda ini, pengajuan
     * e-wallet tidak bisa dibedakan dari pengajuan bank yang nomornya kosong.
     */
    public function test_jalur_ewallet_ditandai_di_basis_data(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), [
                'metode' => 'ewallet',
                'penyedia' => 'GoPay',
            ])
            ->assertSessionHasNoErrors();

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $this->assertSame('ewallet', $pengajuan->metode);
        $this->assertSame('GoPay', $pengajuan->penyedia);
        $this->assertTrue($pengajuan->isEwallet());

        // Nama penerima tetap diambil dari data mahasiswa.
        $this->assertSame('Budi', $pengajuan->atas_nama);
    }

    /**
     * Jalur e-wallet tidak menanyakan nomor — admin menanyakannya lewat
     * WhatsApp. Memaksanya terisi hanya akan menyimpan nilai palsu yang nanti
     * terbaca admin seolah-olah nomor sungguhan.
     */
    public function test_jalur_ewallet_tidak_butuh_nomor(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), ['metode' => 'ewallet', 'penyedia' => 'DANA'])
            ->assertSessionHasNoErrors();

        $this->assertNull(PengajuanCashback::where('user_id', $user->id)->value('nomor'));
    }

    /**
     * Nomor rekening yang sempat terisi sebelum mahasiswa beralih ke jalur
     * e-wallet tidak boleh ikut tersimpan: admin akan membacanya sebagai nomor
     * e-wallet yang tidak pernah diberikan siapa pun.
     */
    public function test_nomor_rekening_dibuang_pada_jalur_ewallet(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), [
                'metode' => 'ewallet',
                'penyedia' => 'GoPay',
                'nomor' => '1234567890',
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull(PengajuanCashback::where('user_id', $user->id)->value('nomor'));
    }

    public function test_jalur_ewallet_hanya_menerima_ewallet_yang_dilayani(): void
    {
        foreach (['GoPay', 'DANA'] as $ewallet) {
            $user = $this->mahasiswa();

            $this->actingAs($user)
                ->post(route('cashback.store'), ['metode' => 'ewallet', 'penyedia' => $ewallet])
                ->assertSessionHasNoErrors();

            $this->assertSame($ewallet, PengajuanCashback::where('user_id', $user->id)->value('penyedia'));
        }

        // Bank tidak boleh menyelinap lewat jalur e-wallet, dan sebaliknya.
        foreach (['ShopeePay', 'OVO', 'BCA', ''] as $bukan) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), ['metode' => 'ewallet', 'penyedia' => $bukan])
                ->assertSessionHasErrors('penyedia');
        }

        $this->actingAs($this->mahasiswa())
            ->post(route('cashback.store'), array_merge($this->dataPengajuan($this->ganjil), [
                'penyedia' => 'GoPay',
            ]))
            ->assertSessionHasErrors('penyedia');
    }

    public function test_metode_wajib_dan_harus_dikenali(): void
    {
        foreach ([null, '', 'tunai', 'transfer', 'EWALLET'] as $metode) {
            $this->actingAs($this->mahasiswa())
                ->post(route('cashback.store'), array_merge(
                    $this->dataPengajuan($this->ganjil),
                    ['metode' => $metode]
                ))
                ->assertSessionHasErrors('metode');
        }

        $this->assertDatabaseCount('pengajuan_cashback', 0);
    }

    public function test_halaman_menyebut_kedua_jalur(): void
    {
        $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee('Nama Bank')
            ->assertSee('Nomor Rekening')
            // Jalur bank ditandai di formulir utama.
            ->assertSee('name="metode" value="bank"', false)
            // Jalur e-wallet punya formulirnya sendiri di dalam modal.
            ->assertSee('id="formEwallet"', false)
            ->assertSee('name="metode" value="ewallet"', false)
            ->assertSee('Tidak punya rekening bank atas nama sendiri?')
            ->assertSee('Lanjutkan dengan Nomor Rekening');
    }

    /**
     * Pilihan e-wallet di modal harus sama dengan yang diterima server.
     * Daftar kembar pasti berbeda suatu saat, dan akibatnya mahasiswa memilih
     * e-wallet yang justru ditolak.
     */
    public function test_pilihan_ewallet_di_modal_diterima_server(): void
    {
        $html = $this->actingAs($this->mahasiswa())
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<form id="formEwallet".*?</form>#s', $html, $formulir);
        $this->assertNotEmpty($formulir, 'Formulir e-wallet tidak ditemukan');

        preg_match_all('#name="penyedia" id="ewallet[0-9]+"\s+value="([^"]+)"#', $formulir[0], $cocok);

        $this->assertSame(
            PengajuanCashback::daftarEwallet(),
            array_map('html_entity_decode', $cocok[1]),
            'Pilihan e-wallet di modal harus sama dengan config'
        );
    }

    /** Yang diminta: GoPay dan DANA. */
    public function test_ewallet_yang_dilayani_gopay_dan_dana(): void
    {
        $this->assertSame(['GoPay', 'DANA'], PengajuanCashback::daftarEwallet());
    }

    // ---------- Pesan WhatsApp ----------

    /**
     * Pesannya sudah terisi, jadi mahasiswa tidak perlu menyusun sendiri dan
     * admin menerima permintaan yang seragam — lengkap dengan NIM dan prodi,
     * supaya ia tidak perlu bertanya balik siapa pengirimnya.
     */
    public function test_pesan_wa_memuat_identitas_dan_ewallet_pilihan(): void
    {
        $user = $this->mahasiswa();

        $pengajuan = PengajuanCashback::create($this->dataPengajuan($this->ganjil) + [
            'user_id' => $user->id, 'jumlah' => 100000, 'status' => 'menunggu',
        ]);

        $pengajuan->forceFill(['metode' => 'ewallet', 'penyedia' => 'DANA', 'nomor' => null])->save();

        $pesan = rawurldecode(parse_url($pengajuan->fresh()->tautanWa(), PHP_URL_QUERY));

        $this->assertStringContainsString('Hai Admin UNSIA Story', $pesan);
        $this->assertStringContainsString('saya Budi', $pesan);
        $this->assertStringContainsString('NIM '.$user->nim, $pesan);
        $this->assertStringContainsString('prodi Akuntansi', $pesan);
        $this->assertStringContainsString('tidak memiliki akun bank dengan atas nama pribadi saya', $pesan);
        $this->assertStringContainsString('pada e-wallet DANA saya', $pesan);

        // Nomornya dari config, bukan ditulis langsung — nomor yang ditulis di
        // tampilan pernah beda satu digit dari nomor di tautannya selama
        // berbulan-bulan tanpa terdeteksi.
        $this->assertStringStartsWith(
            'https://wa.me/'.config('kontak.cashback.wa'),
            $pengajuan->tautanWa()
        );
    }

    /**
     * Pengajuan e-wallet tidak bisa dicairkan sampai admin tahu nomornya, jadi
     * tombol kirim pesan harus tetap ada di riwayat — bukan hanya sekali
     * sesudah mengajukan, yang mudah terlewat.
     */
    public function test_tombol_wa_tetap_ada_di_riwayat_pengajuan_ewallet(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), ['metode' => 'ewallet', 'penyedia' => 'GoPay'])
            ->assertSessionHas('waCashback');

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertSee(route('cashback.wa', $pengajuan->id), false);
    }

    /** Pengajuan bank tidak perlu — dan tidak boleh — menawarkan tombol itu. */
    public function test_tidak_ada_tombol_wa_pada_pengajuan_bank(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)
            ->post(route('cashback.store'), $this->dataPengajuan($this->ganjil))
            ->assertSessionMissing('waCashback');

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->assertDontSee(route('cashback.wa', $pengajuan->id), false);
    }

    // ---------- Status chat WhatsApp ----------

    /**
     * Pengajuan e-wallet tidak bisa diproses sampai admin tahu nomornya, dan
     * nomor itu hanya didapat lewat chat. Tanpa penanda ini admin tidak bisa
     * membedakan "menunggu dihubungi" dari "mahasiswanya belum menghubungi
     * sama sekali" — padahal yang pertama menunggu admin, yang kedua
     * menunggu mahasiswanya.
     */
    public function test_membuka_chat_menandai_pengajuan_dan_meneruskan_ke_whatsapp(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), [
            'metode' => 'ewallet', 'penyedia' => 'DANA',
        ]);

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $this->assertFalse($pengajuan->waSudahDibuka());

        $this->actingAs($user)
            ->post(route('cashback.wa', $pengajuan->id))
            ->assertRedirect($pengajuan->tautanWa());

        $this->assertTrue($pengajuan->fresh()->waSudahDibuka());
    }

    /**
     * Dicatat sekali saja. Yang berguna bagi admin adalah sejak kapan
     * mahasiswa tahu harus menghubungi, bukan kapan terakhir ia menekan
     * tombolnya — menimpanya tiap kali justru menghapus informasi itu.
     */
    public function test_waktu_pembukaan_pertama_tidak_tertimpa(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), [
            'metode' => 'ewallet', 'penyedia' => 'GoPay',
        ]);

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $pertama = now()->subDays(3);
        $pengajuan->forceFill(['wa_dibuka_pada' => $pertama])->save();

        $this->actingAs($user)->post(route('cashback.wa', $pengajuan->id));

        $this->assertSame(
            $pertama->toDateTimeString(),
            $pengajuan->fresh()->wa_dibuka_pada->toDateTimeString()
        );
    }

    /**
     * Tombol di modal membuka WhatsApp lebih dulu lalu mengabarkannya lewat
     * isian tersembunyi. Tanpa kabar itu pembukaannya tidak terlacak sama
     * sekali: apa pun yang terjadi di tab WhatsApp tidak sampai ke server.
     */
    public function test_pengajuan_yang_sekaligus_membuka_chat_langsung_ditandai(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), [
            'metode' => 'ewallet', 'penyedia' => 'GoPay', 'wa_dibuka' => '1',
        ])->assertSessionHasNoErrors();

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $this->assertTrue($pengajuan->waSudahDibuka());

        // Tombol besar "kirim pesan" tidak ditawarkan lagi — chat-nya sudah
        // terbuka, dan menyuruhnya mengulang hanya membingungkan.
        $this->assertNull(session('waCashback'));
    }

    public function test_pengajuan_tanpa_membuka_chat_belum_ditandai(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), [
            'metode' => 'ewallet', 'penyedia' => 'GoPay',
        ]);

        $this->assertFalse(
            PengajuanCashback::where('user_id', $user->id)->first()->waSudahDibuka()
        );
    }

    public function test_status_chat_tampil_di_riwayat(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), [
            'metode' => 'ewallet', 'penyedia' => 'GoPay',
        ]);

        $this->actingAs($user)->get(route('cashback.index'))
            ->assertSee('Chat belum dibuka');

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();
        $this->actingAs($user)->post(route('cashback.wa', $pengajuan->id));

        $this->actingAs($user)->get(route('cashback.index'))
            ->assertSee('Chat sudah dibuka')
            ->assertDontSee('Chat belum dibuka');
    }

    public function test_chat_orang_lain_tidak_bisa_ditandai(): void
    {
        $pemilik = $this->mahasiswa();

        $this->actingAs($pemilik)->post(route('cashback.store'), [
            'metode' => 'ewallet', 'penyedia' => 'GoPay',
        ]);

        $pengajuan = PengajuanCashback::where('user_id', $pemilik->id)->first();

        $this->actingAs($this->mahasiswa())
            ->post(route('cashback.wa', $pengajuan->id))
            ->assertForbidden();

        $this->assertFalse($pengajuan->fresh()->waSudahDibuka());
    }

    /** Pengajuan bank tidak punya chat untuk dibuka. */
    public function test_pengajuan_bank_tidak_punya_tombol_chat(): void
    {
        $user = $this->mahasiswa();

        $this->actingAs($user)->post(route('cashback.store'), $this->dataPengajuan($this->ganjil));

        $pengajuan = PengajuanCashback::where('user_id', $user->id)->first();

        $this->actingAs($user)
            ->post(route('cashback.wa', $pengajuan->id))
            ->assertNotFound();
    }

    /**
     * Tautan WhatsApp untuk tiap e-wallet sudah menempel pada pilihannya
     * sejak halaman dirender. Tombolnya harus memegangnya pada saat ditekan:
     * peramban memblokir jendela baru yang dibuka setelah halaman berpindah.
     */
    public function test_tautan_wa_menempel_pada_tiap_pilihan_ewallet(): void
    {
        $user = $this->mahasiswa();

        $html = $this->actingAs($user)
            ->get(route('cashback.index'))
            ->assertStatus(200)
            ->getContent();

        foreach (PengajuanCashback::daftarEwallet() as $ewallet) {
            $tautan = PengajuanCashback::tautanWaUntuk($user, $ewallet);

            $this->assertStringContainsString(
                'data-wa="'.e($tautan).'"',
                $html,
                "Pilihan {$ewallet} harus membawa tautan WhatsApp-nya sendiri"
            );
        }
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

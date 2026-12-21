<?php

namespace Tests\Feature;

use App\Models\RplLead;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Nomor WhatsApp prospek Konversi: terenkripsi di basis data, asli di aplikasi.
 *
 * Tujuannya satu — kebocoran basis data tidak langsung memampangkan nomor siapa
 * pun. Dump cadangan yang kena akses, phpMyAdmin terbuka, injeksi SQL: ketiganya
 * hanya mendapat ciphertext.
 *
 * Yang dijaga di sini bukan cuma "terenkripsi", melainkan empat hal yang
 * masing-masing bisa membatalkan seluruh gunanya tanpa terlihat:
 *
 *   1. Nilai di kolomnya benar-benar bukan nomor aslinya
 *   2. Aplikasi tetap membaca nomor asli
 *   3. Baris lama yang masih polos tidak menjatuhkan halaman
 *   4. Pencarian nomor tetap bekerja walau LIKE di SQL tidak mungkin lagi
 */
class NomorTerenkripsiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    private function prospek(array $ganti = []): RplLead
    {
        return RplLead::create(array_merge([
            'nama' => 'Budi Santoso',
            'email' => 'budi@contoh.id',
            'whatsapp' => '081234567890',
            'sumber' => 'RPL Konversi',
            'prodi_cocok' => 'Sistem Informasi',
            'jenis_rpl' => 'Transfer Kuliah Belum Selesai (S1)',
            'input_mk' => json_encode(['selected' => [], 'freetext' => []]),
        ], $ganti));
    }

    /** Nilai MENTAH di kolomnya, tanpa lewat cast. */
    private function mentah(RplLead $lead): ?string
    {
        return DB::table('rpl_leads')->where('id', $lead->id)->value('whatsapp');
    }

    // ---------- Tersimpan terenkripsi ----------

    public function test_nomor_tidak_tersimpan_apa_adanya(): void
    {
        $lead = $this->prospek(['whatsapp' => '081234567890']);

        $mentah = $this->mentah($lead);

        $this->assertNotSame('081234567890', $mentah);
        $this->assertStringNotContainsString('081234567890', $mentah, 'Nomor aslinya tidak boleh terbaca di kolomnya');
        $this->assertSame('081234567890', Crypt::decryptString($mentah), 'Harus bisa didekripsi kembali');
    }

    /** Aplikasi membaca nomor asli, tanpa perlu tahu kolomnya terenkripsi. */
    public function test_aplikasi_membaca_nomor_asli(): void
    {
        $lead = $this->prospek(['whatsapp' => '081234567890']);

        $this->assertSame('081234567890', $lead->fresh()->whatsapp);
    }

    /**
     * Nomor yang sama menghasilkan ciphertext berbeda.
     *
     * Ini bukan kekurangan melainkan syarat: ciphertext yang selalu sama untuk
     * masukan yang sama membuat siapa pun yang memegang dump bisa mengetahui
     * dua baris memakai nomor yang sama, dan dengan daftar nomor yang ditebak
     * ia bisa mencocokkannya satu per satu.
     *
     * Sekaligus alasan kenapa LIKE di SQL tidak lagi mungkin.
     */
    public function test_nomor_sama_menghasilkan_ciphertext_berbeda(): void
    {
        $satu = $this->prospek(['whatsapp' => '081234567890']);
        $dua = $this->prospek(['email' => 'b@contoh.id', 'whatsapp' => '081234567890']);

        $this->assertNotSame($this->mentah($satu), $this->mentah($dua));
    }

    /**
     * Nilai kosong tetap terbaca kosong, tidak dicoba didekripsi.
     *
     * Kolomnya sendiri NOT NULL — prospek tanpa nomor tidak ada gunanya, dan
     * formulir publiknya memang mewajibkannya. Tetapi cast tetap menangani
     * kekosongan: memaksakan dekripsi atas string kosong hanya menghasilkan
     * galat untuk keadaan yang sebenarnya tidak perlu dipersoalkan.
     */
    public function test_nilai_kosong_tidak_dicoba_didekripsi(): void
    {
        $lead = $this->prospek();

        DB::table('rpl_leads')->where('id', $lead->id)->update(['whatsapp' => '']);

        $this->assertSame('', $lead->fresh()->whatsapp);
        $this->assertFalse($lead->fresh()->nomorMasihPolos(), 'Kosong bukan "polos yang perlu dienkripsi"');
    }

    /**
     * Kolomnya harus muat menampung ciphertext.
     *
     * Semula VARCHAR(20) — cukup untuk nomor polos, jauh dari cukup untuk
     * hasil enkripsinya. Pada mode non-strict MySQL memotongnya DIAM-DIAM, dan
     * nomor yang terpotong tidak bisa didekripsi lagi selamanya.
     */
    public function test_kolomnya_cukup_panjang_untuk_ciphertext(): void
    {
        $lead = $this->prospek(['whatsapp' => '081234567890']);

        $mentah = $this->mentah($lead);

        $this->assertGreaterThan(100, strlen($mentah), 'Ciphertext jauh lebih panjang dari nomornya');
        $this->assertSame('081234567890', Crypt::decryptString($mentah), 'Kalau terpotong, ini yang gagal');
        $this->assertTrue(Schema::hasColumn('rpl_leads', 'whatsapp'));
    }

    // ---------- Baris lama yang masih polos ----------

    /**
     * Baris lama tidak boleh menjatuhkan halaman.
     *
     * Barisnya terkumpul sejak September dalam bentuk polos, dan hosting yang
     * dipakai tidak punya akses Terminal — jadi tidak ada cara mengubahnya
     * massal sebelum kodenya hidup. Cast bawaan Laravel akan melempar
     * DecryptException dan menjatuhkan SELURUH halaman panel, bukan cuma
     * barisnya.
     */
    public function test_nomor_polos_lama_tetap_terbaca(): void
    {
        $lead = $this->prospek();

        // Ditulis langsung ke kolomnya, meniru baris yang tersimpan sebelum
        // enkripsi ini ada.
        DB::table('rpl_leads')->where('id', $lead->id)->update(['whatsapp' => '081299998888']);

        $this->assertSame('081299998888', $lead->fresh()->whatsapp);
    }

    public function test_halaman_panel_tidak_jatuh_oleh_nomor_polos(): void
    {
        $lead = $this->prospek(['nama' => 'Nomor Polos']);
        DB::table('rpl_leads')->where('id', $lead->id)->update(['whatsapp' => '081299998888']);

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index'))
            ->assertStatus(200)
            ->assertSee('Nomor Polos');
    }

    public function test_nomor_polos_terdeteksi(): void
    {
        $polos = $this->prospek();
        DB::table('rpl_leads')->where('id', $polos->id)->update(['whatsapp' => '081299998888']);

        $this->assertTrue($polos->fresh()->nomorMasihPolos());
        $this->assertFalse($this->prospek(['email' => 'b@contoh.id'])->nomorMasihPolos());
    }

    // ---------- Tombol enkripsi baris lama ----------

    public function test_tombol_enkripsi_mengubah_nomor_polos(): void
    {
        $lead = $this->prospek();
        DB::table('rpl_leads')->where('id', $lead->id)->update(['whatsapp' => '081299998888']);

        $this->actingAs($this->admin())
            ->post(route('admin.rpl.enkripsi-nomor'))
            ->assertRedirect();

        $mentah = $this->mentah($lead);

        $this->assertStringNotContainsString('081299998888', $mentah);
        $this->assertSame('081299998888', Crypt::decryptString($mentah), 'Nomornya harus utuh sesudah dienkripsi');
        $this->assertFalse($lead->fresh()->nomorMasihPolos());
    }

    /** Yang sudah terenkripsi tidak dienkripsi dua kali. */
    public function test_nomor_yang_sudah_terenkripsi_dilewati(): void
    {
        $lead = $this->prospek(['whatsapp' => '081234567890']);
        $sebelum = $this->mentah($lead);

        $this->actingAs($this->admin())->post(route('admin.rpl.enkripsi-nomor'));

        $this->assertSame($sebelum, $this->mentah($lead), 'Barisnya tidak perlu disentuh sama sekali');
        $this->assertSame('081234567890', $lead->fresh()->whatsapp);
    }

    /** Peringatan di panel hanya muncul kalau memang masih ada nomor polos. */
    public function test_peringatan_muncul_dan_hilang_sendiri(): void
    {
        $lead = $this->prospek();
        DB::table('rpl_leads')->where('id', $lead->id)->update(['whatsapp' => '081299998888']);

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index'))
            ->assertSee('masih tersimpan');

        $this->actingAs($this->admin())->post(route('admin.rpl.enkripsi-nomor'));

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index'))
            ->assertDontSee('masih tersimpan');
    }

    // ---------- Pencarian tetap bekerja ----------

    /**
     * Pencarian nomor harus tetap bekerja walau LIKE di SQL tidak mungkin lagi.
     *
     * Kalau penyaringnya tertinggal di kueri, hasilnya selalu nihil — dan nihil
     * terlihat persis seperti "tidak ada yang cocok", jadi tidak ada yang
     * melaporkannya.
     */
    public function test_pencarian_nomor_lengkap_tetap_menemukan(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'whatsapp' => '081298765432']);
        $this->prospek(['nama' => 'Budi Lain', 'email' => 'b@contoh.id', 'whatsapp' => '081211112222']);

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index', ['cari' => '081298765432']))
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Lain');
    }

    /** Pencarian SEBAGIAN nomor juga tetap bekerja — ini justru yang paling dipakai. */
    public function test_pencarian_sebagian_nomor_tetap_menemukan(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'whatsapp' => '081298765432']);
        $this->prospek(['nama' => 'Budi Lain', 'email' => 'b@contoh.id', 'whatsapp' => '081211112222']);

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index', ['cari' => '98765']))
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Lain');
    }

    /** Nomor yang disalin lengkap dengan +62 dan tanda hubung tetap ketemu. */
    public function test_pencarian_nomor_mengabaikan_tanda_baca(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'whatsapp' => '081298765432']);

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index', ['cari' => '+62 812-9876-5432']))
            ->assertSee('Siti Aminah');
    }

    /** Nama dan email tetap bisa dicari, keduanya tidak terenkripsi. */
    public function test_pencarian_nama_dan_email_tetap_bekerja(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.id']);
        $this->prospek(['nama' => 'Budi Lain', 'email' => 'budi2@contoh.id', 'whatsapp' => '081211112222']);

        foreach (['Siti', 'siti@contoh.id'] as $kata) {
            $this->actingAs($this->admin())
                ->get(route('admin.rpl.index', ['cari' => $kata]))
                ->assertSee('Siti Aminah')
                ->assertDontSee('Budi Lain');
        }
    }

    /** Pengelompokan per orang tetap bekerja: pembakuannya memakai nomor asli. */
    public function test_pengelompokan_per_nomor_tetap_bekerja(): void
    {
        foreach (['081234567890', '+62 812-3456-7890', '6281234567890'] as $i => $nomor) {
            $this->prospek(['email' => "orang{$i}@contoh.id", 'whatsapp' => $nomor]);
        }

        $orang = $this->actingAs($this->admin())
            ->get(route('admin.rpl.index'))
            ->viewData('orang');

        $this->assertSame(1, $orang->total(), 'Tiga penulisan nomor yang sama harus jadi satu orang');
    }

    /** Tautan follow up tetap berisi nomor asli, bukan ciphertext. */
    public function test_tautan_follow_up_memakai_nomor_asli(): void
    {
        $this->prospek(['whatsapp' => '081234567890']);

        $this->actingAs($this->admin())
            ->get(route('admin.rpl.index'))
            ->assertSee('https://wa.me/6281234567890', false);
    }

    // ---------- Formulir publik ----------

    /** Nomor dari formulir publik langsung tersimpan terenkripsi. */
    public function test_kiriman_formulir_publik_langsung_terenkripsi(): void
    {
        $lead = $this->prospek(['whatsapp' => '081333331686']);

        $mentah = $this->mentah($lead);

        $this->assertStringNotContainsString('081333331686', $mentah);

        try {
            $this->assertSame('081333331686', Crypt::decryptString($mentah));
        } catch (DecryptException) {
            $this->fail('Nomor dari jalur penyimpanan biasa harus terenkripsi');
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\KalenderAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Kalender akademik.
 *
 * Tabelnya tersendiri, BUKAN kolom di tahun_ajar. Itu keputusan pokoknya, dan
 * alasannya: tahun_ajar unik per kombinasi tahun DAN semester, sementara satu
 * kalender memuat ganjil dan genap sekaligus dalam satu PDF. Menempelkannya di
 * sana memaksa berkas yang sama diunggah dua kali.
 */
class KalenderAkademikTest extends TestCase
{
    use RefreshDatabase;

    private const FOLDER = 'assets/document/kalender';

    /** Berkas yang sudah ada sebelum tes jalan. */
    private array $berkasAwal = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->berkasAwal = $this->isiFolder();
    }

    /**
     * Membuang HANYA berkas yang dibuat tes ini.
     *
     * Unggahannya memakai move() ke public/, bukan disk palsu, jadi tidak ada
     * yang membersihkannya sendiri. Tetapi menghapus seluruh isi folder juga
     * tidak boleh: di mesin pengembang folder itu bisa berisi kalender
     * sungguhan yang baru diunggah lewat panel, dan tes tidak berhak
     * membuangnya. Karena itu yang dibuang hanya selisihnya.
     */
    protected function tearDown(): void
    {
        foreach (array_diff($this->isiFolder(), $this->berkasAwal) as $berkas) {
            File::delete($berkas);
        }

        parent::tearDown();
    }

    /** @return list<string> */
    private function isiFolder(): array
    {
        if (! File::isDirectory(public_path(self::FOLDER))) {
            return [];
        }

        return File::glob(public_path(self::FOLDER.'/*.pdf')) ?: [];
    }

    private function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    /**
     * PDF uji yang sah.
     *
     * Isinya dibuat benar-benar berbentuk PDF, bukan berkas kosong berekstensi
     * .pdf: aturan validasinya memeriksa mimetypes, bukan cuma ekstensinya.
     */
    private function pdf(string $nama = 'kalender-uji.pdf'): UploadedFile
    {
        $isi = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            . "2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]>>endobj\n"
            . "trailer<</Root 1 0 R>>\n%%EOF";

        $jalur = tempnam(sys_get_temp_dir(), 'pdf').'.pdf';
        file_put_contents($jalur, $isi);

        return new UploadedFile($jalur, $nama, 'application/pdf', null, true);
    }

    private function data(array $ganti = []): array
    {
        return array_merge(['tahun_ajar' => '2026/2027'], $ganti);
    }

    // ---------- Siapa yang boleh masuk ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.kalender.index'))->assertRedirect('/admin/login');
    }

    /** Menu ini khusus Super Admin, sama seperti Tahun Ajar. */
    public function test_admin_biasa_tidak_boleh_masuk(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.kalender.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_superadmin_boleh_masuk(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.kalender.index'))
            ->assertStatus(200);
    }

    // ---------- Satu tahun ajar satu kalender ----------

    /**
     * Tidak ada semester di sini, dan itu inti perubahannya.
     *
     * Kalau suatu saat ada yang menambahkan kolom semester, kalender yang sama
     * akan kembali harus diunggah dua kali — persis masalah yang membuatnya
     * dipindah dari tabel tahun_ajar.
     */
    public function test_tabelnya_tidak_mengenal_semester(): void
    {
        $this->assertFalse(
            \Illuminate\Support\Facades\Schema::hasColumn('kalender_akademik', 'ganjil_genap'),
            'Kalender tidak boleh dipecah per semester: satu berkas memuat keduanya'
        );
    }

    /** Kolom yang sempat dicoba di tahun_ajar harus sudah tidak ada. */
    public function test_kolom_kalender_tidak_ada_lagi_di_tahun_ajar(): void
    {
        foreach (['kalender', 'kalender_aktif'] as $kolom) {
            $this->assertFalse(
                \Illuminate\Support\Facades\Schema::hasColumn('tahun_ajar', $kolom),
                "Kolom {$kolom} harus sudah dibuang dari tahun_ajar"
            );
        }
    }

    public function test_tahun_ajar_yang_sama_ditolak(): void
    {
        KalenderAkademik::create(['tahun_ajar' => '2026/2027']);

        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data())
            ->assertSessionHasErrors('tahun_ajar');

        $this->assertSame(1, KalenderAkademik::count());
    }

    public function test_format_tahun_ajar_dijaga(): void
    {
        foreach (['2026', '2026-2027', 'dua ribu', '2026/27'] as $salah) {
            $this->actingAs($this->superadmin())
                ->post(route('admin.kalender.store'), $this->data(['tahun_ajar' => $salah]))
                ->assertSessionHasErrors('tahun_ajar');
        }

        $this->assertSame(0, KalenderAkademik::count());
    }

    // ---------- Unggahan ----------

    public function test_bisa_dibuat_tanpa_berkas_dulu(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data())
            ->assertRedirect(route('admin.kalender.index'));

        $kalender = KalenderAkademik::first();

        $this->assertNull($kalender->berkas);
        $this->assertFalse($kalender->tayang());
    }

    public function test_unggahan_pdf_tersimpan(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data(['berkas' => $this->pdf()]))
            ->assertRedirect(route('admin.kalender.index'));

        $kalender = KalenderAkademik::first();

        $this->assertNotNull($kalender->berkas);
        $this->assertTrue($kalender->punyaBerkas(), 'Berkasnya harus benar-benar ada di server');
        $this->assertStringStartsWith(self::FOLDER, $kalender->berkas);
    }

    /**
     * Nama berkasnya dibuat sendiri, tidak memakai nama asli unggahan.
     *
     * Nama dari pengguna bisa mengandung spasi dan tanda baca yang menyulitkan
     * di URL, dan dua unggahan bernama sama akan saling menimpa.
     */
    public function test_nama_berkas_tidak_memakai_nama_asli(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data([
                'berkas' => $this->pdf('Kalender Akademik FINAL (revisi 2).pdf'),
            ]));

        $berkas = KalenderAkademik::first()->berkas;

        $this->assertStringNotContainsString(' ', $berkas);
        $this->assertStringNotContainsString('(', $berkas);
        $this->assertStringContainsString('2026-2027', $berkas);
    }

    public function test_berkas_selain_pdf_ditolak(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data([
                'berkas' => UploadedFile::fake()->image('kalender.jpg'),
            ]))
            ->assertSessionHasErrors('berkas');

        $this->assertSame(0, KalenderAkademik::count());
    }

    /**
     * Berkas apa pun bisa dinamai .pdf, jadi isinya ikut diperiksa.
     *
     * Tanpa aturan mimetypes, gambar yang ekstensinya diganti akan lolos dan
     * menghasilkan penampil yang gagal memuat di halaman publik.
     */
    public function test_berkas_berekstensi_pdf_tapi_bukan_pdf_ditolak(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data([
                'berkas' => UploadedFile::fake()->create('kalender.pdf', 20, 'image/jpeg'),
            ]))
            ->assertSessionHasErrors('berkas');
    }

    /** Berkas lama dibuang saat diganti, supaya folder unggahan tidak menumpuk. */
    public function test_berkas_lama_dibuang_saat_diganti(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data(['berkas' => $this->pdf()]));

        $kalender = KalenderAkademik::first();
        $lama = public_path($kalender->berkas);

        $this->assertFileExists($lama);

        $this->actingAs($this->superadmin())
            ->put(route('admin.kalender.update', $kalender->id), $this->data([
                'berkas' => $this->pdf('kalender-uji-baru.pdf'),
            ]));

        $this->assertFileDoesNotExist($lama);
        $this->assertTrue($kalender->fresh()->punyaBerkas());
    }

    public function test_berkas_ikut_terhapus_saat_barisnya_dihapus(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data(['berkas' => $this->pdf()]));

        $kalender = KalenderAkademik::first();
        $jalur = public_path($kalender->berkas);

        $this->actingAs($this->superadmin())
            ->delete(route('admin.kalender.destroy', $kalender->id));

        $this->assertFileDoesNotExist($jalur);
        $this->assertSame(0, KalenderAkademik::count());
    }

    // ---------- Penanda tayang ----------

    /**
     * Berkas baru TIDAK langsung tayang.
     *
     * Kalender semester depan sering sudah di tangan sebelum pengumumannya
     * resmi, dan menayangkannya sendiri berarti kalender yang belum disetujui
     * bisa terbit hanya karena seseorang mengunggahnya lebih dulu.
     */
    public function test_unggahan_baru_tidak_langsung_tayang(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data(['berkas' => $this->pdf()]));

        $this->assertFalse(KalenderAkademik::first()->aktif);
    }

    /** Aktif tanpa berkas bukan tayang: ia hanya menghasilkan penampil kosong. */
    public function test_aktif_tanpa_berkas_tidak_dianggap_tayang(): void
    {
        $kalender = KalenderAkademik::create(['tahun_ajar' => '2026/2027', 'aktif' => true]);

        $this->assertFalse($kalender->tayang());
    }

    /** Jalur tercatat tetapi berkasnya tidak ada juga bukan tayang. */
    public function test_berkas_hilang_tidak_dianggap_tayang(): void
    {
        $kalender = KalenderAkademik::create([
            'tahun_ajar' => '2026/2027',
            'berkas' => self::FOLDER.'/tidak-ada.pdf',
            'aktif' => true,
        ]);

        $this->assertFalse($kalender->tayang());
        $this->assertFalse($kalender->punyaBerkas());
    }

    public function test_mematikan_penanda_lewat_formulir(): void
    {
        $kalender = KalenderAkademik::create(['tahun_ajar' => '2026/2027', 'aktif' => true]);

        // Checkbox yang tidak dicentang tidak terkirim; formulirnya mengandalkan
        // hidden 0 di depannya. Di sini nilainya dikirim langsung.
        $this->actingAs($this->superadmin())
            ->put(route('admin.kalender.update', $kalender->id), $this->data(['aktif' => 0]));

        $this->assertFalse($kalender->fresh()->aktif);
    }

    /** Menghapus berkasnya ikut mematikan penandanya. */
    public function test_menghapus_berkas_mematikan_penanda(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data([
                'berkas' => $this->pdf(),
                'aktif' => 1,
            ]));

        $kalender = KalenderAkademik::first();
        $jalur = public_path($kalender->berkas);

        $this->actingAs($this->superadmin())
            ->put(route('admin.kalender.update', $kalender->id), $this->data([
                'aktif' => 1,
                'hapus_berkas' => 1,
            ]));

        $segar = $kalender->fresh();

        $this->assertNull($segar->berkas);
        $this->assertFalse($segar->aktif, 'Aktif tanpa berkas hanya menghasilkan penampil kosong');
        $this->assertFileDoesNotExist($jalur);
    }

    // ---------- Halaman publik ----------

    public function test_halaman_publik_menyembunyikan_yang_belum_tayang(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data(['berkas' => $this->pdf()]));

        $this->get(route('kalender-akademik'))
            ->assertStatus(200)
            ->assertSee('belum tersedia');
    }

    public function test_halaman_publik_menampilkan_yang_tayang(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.kalender.store'), $this->data([
                'berkas' => $this->pdf(),
                'aktif' => 1,
            ]));

        $this->get(route('kalender-akademik'))
            ->assertStatus(200)
            ->assertSee('Kalender Akademik 2026/2027')
            ->assertDontSee('belum tersedia');
    }

    /**
     * Yang terbaru masuk penampil, sisanya cukup tautan unduh.
     *
     * Merender beberapa PDF sekaligus membuat ponsel kelas bawah membeku, dan
     * yang dicari orang hampir selalu kalender periode berjalan.
     */
    public function test_hanya_yang_terbaru_yang_dirender(): void
    {
        foreach (['2025/2026', '2026/2027'] as $tahun) {
            $this->actingAs($this->superadmin())
                ->post(route('admin.kalender.store'), [
                    'tahun_ajar' => $tahun,
                    'berkas' => $this->pdf(),
                    'aktif' => 1,
                ]);
        }

        $halaman = $this->get(route('kalender-akademik'))->assertStatus(200);

        $this->assertSame('2026/2027', $halaman->viewData('terbaru')->tahun_ajar);
        $this->assertCount(1, $halaman->viewData('lainnya'));
        $halaman->assertSee('Periode lainnya');
    }

    public function test_menu_kalender_ada_di_sidebar_superadmin(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.kalender.index'))
            ->assertStatus(200)
            ->assertSee(route('admin.kalender.index'), false)
            ->assertSee('Kalender Akademik');
    }
}

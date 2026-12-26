<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\RplLead;
use App\Support\AsalKunjungan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pencatatan iklan mana yang membawa seorang prospek.
 *
 * Yang dijaga di sini bukan sekadar "kolomnya terisi". Yang dijaga adalah
 * perilaku yang mudah rusak tanpa gejala: label bertahan lintas halaman,
 * kunjungan biasa tidak menimpa catatan iklan, dan perubahan status di panel
 * tidak menimpanya dengan asal kunjungan ADMIN. Ketiganya gagal diam-diam —
 * barisnya tetap tersimpan rapi, hanya laporannya yang bohong.
 */
class AsalKunjunganTest extends TestCase
{
    use RefreshDatabase;

    private function isiFormulir(array $ganti = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/minta-dihubungi', array_merge([
            'nama' => 'Siti Prospek',
            'telepon' => '081234567890',
            'email' => 'siti@contoh.id',
            'waktu_hubungi' => '10:00 - 12:00',
        ], $ganti));
    }

    /*
    |--------------------------------------------------------------------------
    | Penangkapan label
    |--------------------------------------------------------------------------
    */

    public function test_parameter_ref_dari_iklan_tercatat(): void
    {
        $this->get('/?ref=unsia.my.id_reg');

        $this->assertSame('unsia.my.id_reg', session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_label_bertahan_setelah_pindah_halaman(): void
    {
        // Inti seluruh fitur ini. Pengunjung mendarat membawa ?ref=..., lalu
        // membaca beberapa halaman, baru mengisi formulir — dan pada saat itu
        // parameternya sudah lama hilang dari alamat.
        $this->get('/?ref=unsia.tubel');
        $this->get('/faq');
        $this->get('/minta-dihubungi');

        $this->isiFormulir();

        $this->assertSame('unsia.tubel', CallbackRequest::latest('id')->first()->asal_kunjungan);
    }

    public function test_kunjungan_tanpa_parameter_tidak_menimpa_catatan_iklan(): void
    {
        $this->get('/?ref=unsia.my.id_konv');
        $this->get('/');
        $this->get('/faq');

        $this->assertSame('unsia.my.id_konv', session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_klik_iklan_baru_menimpa_iklan_lama(): void
    {
        // Disengaja: begitulah dasbor iklan menghitungnya, dan angka yang tidak
        // bisa dicocokkan dengan laporan Meta hanya melahirkan dua versi
        // kebenaran.
        $this->get('/?ref=unsia.my.id_reg');
        $this->get('/?ref=unsia.my.id_konv');

        $this->assertSame('unsia.my.id_konv', session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_parameter_utm_dipakai_kalau_ref_tidak_ada(): void
    {
        $this->get('/?utm_source=facebook&utm_campaign=pmb-genap');

        $this->assertSame('utm:facebook/pmb-genap', session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_ref_didahulukan_di_atas_utm(): void
    {
        $this->get('/?utm_source=facebook&ref=unsia.tubel');

        $this->assertSame('unsia.tubel', session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_penanda_klik_hanya_mencatat_platformnya(): void
    {
        $this->get('/?fbclid=IwAR0PengenalKlikYangPanjangSekali');

        // fbclid adalah pengenal yang bisa ditelusuri kembali ke satu klik
        // tertentu. Menyimpannya utuh berarti menaruh data perilaku perorangan
        // di tabel yang tidak dirancang untuk itu.
        $tercatat = session(AsalKunjungan::KUNCI_SESI);

        $this->assertSame('meta', $tercatat);
        $this->assertStringNotContainsString('IwAR0', (string) $tercatat);
    }

    public function test_kunjungan_langsung_tercatat_sebagai_langsung(): void
    {
        $this->get('/');

        $this->assertSame(AsalKunjungan::LANGSUNG, session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_perujuk_luar_tercatat_nama_hostnya(): void
    {
        $this->get('/', ['referer' => 'https://www.instagram.com/p/abc123/']);

        $this->assertSame('rujukan:instagram.com', session(AsalKunjungan::KUNCI_SESI));
    }

    public function test_pindah_halaman_di_dalam_situs_bukan_rujukan(): void
    {
        // Tanpa pemeriksaan ini, setiap pengunjung yang mengeklik tautan apa pun
        // akan tercatat dirujuk oleh situs ini sendiri.
        $this->get('/', ['referer' => config('app.url').'/faq']);

        $this->assertSame(AsalKunjungan::LANGSUNG, session(AsalKunjungan::KUNCI_SESI));
    }

    /*
    |--------------------------------------------------------------------------
    | Pembersihan nilai
    |--------------------------------------------------------------------------
    */

    public function test_label_dipotong_sepanjang_kolomnya(): void
    {
        $this->get('/?ref='.str_repeat('a', 500));

        $this->assertSame(
            AsalKunjungan::PANJANG_MAKS,
            mb_strlen((string) session(AsalKunjungan::KUNCI_SESI)),
            'Label yang lebih panjang dari kolomnya harus dipotong di sini, bukan '
            .'dibiarkan ditolak MySQL — kegagalannya akan menjatuhkan penyimpanan '
            .'prospeknya, bukan sekadar labelnya.'
        );
    }

    public function test_huruf_berbahaya_dibuang_dari_label(): void
    {
        $this->get('/?ref='.urlencode('<script>alert(1)</script>reg'));

        $tercatat = (string) session(AsalKunjungan::KUNCI_SESI);

        $this->assertStringNotContainsString('<', $tercatat);
        $this->assertStringNotContainsString('>', $tercatat);
    }

    public function test_ref_kosong_tidak_menimpa_apa_pun(): void
    {
        $this->get('/?ref=unsia.my.id_reg');
        $this->get('/?ref=');

        $this->assertSame('unsia.my.id_reg', session(AsalKunjungan::KUNCI_SESI));
    }

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan ke baris prospek
    |--------------------------------------------------------------------------
    */

    public function test_perubahan_status_tidak_menimpa_asal_kunjungan(): void
    {
        $this->get('/?ref=unsia.my.id_reg');
        $this->isiFormulir();

        $callback = CallbackRequest::latest('id')->first();

        // Admin yang menekan "Sudah dihubungi" punya sesinya sendiri, dan sesi
        // itu asalnya "langsung". Kalau pengisiannya dipasang pada saving
        // alih-alih creating, label iklannya tertimpa pada tekanan tombol
        // pertama — dan tidak ada yang akan menyadarinya.
        $callback->update(['status' => 'contacted']);

        $this->assertSame('unsia.my.id_reg', $callback->fresh()->asal_kunjungan);
    }

    public function test_asal_kunjungan_tidak_bisa_diisi_dari_luar(): void
    {
        $this->get('/?ref=unsia.my.id_reg');

        // Kalau kolomnya fillable, satu permintaan POST berisi
        // asal_kunjungan=apa-pun akan mengarang asal prospeknya sendiri.
        $this->isiFormulir(['asal_kunjungan' => 'karangan']);

        $this->assertSame('unsia.my.id_reg', CallbackRequest::latest('id')->first()->asal_kunjungan);
    }

    /**
     * Dikirim lewat endpoint sungguhan, bukan RplLead::create() langsung.
     *
     * Versi pertama tes ini memanggil model langsung dari tubuh tes dan gagal:
     * di luar sebuah permintaan HTTP, sesinya tidak hidup sehingga labelnya
     * null. Yang salah tesnya, bukan kodenya — di produksi baris ini selalu
     * lahir di dalam KonversiController. Memaksa kodenya "lulus" dengan
     * membaca sesi dengan cara lain justru akan menguji keadaan yang tidak
     * pernah terjadi.
     */
    public function test_prospek_konversi_mata_kuliah_ikut_tercatat(): void
    {
        $this->get('/?ref=unsia.my.id_konv');

        $this->post('/konversi-mata-kuliah', [
            'step' => 'lead_submitted',
            'jenis_rpl' => 'pindahan',
            'nama' => 'Budi Konversi',
            'email' => 'budi@contoh.id',
            'whatsapp' => '081234567890',
            // Isian ini dikirim sebagai JSON oleh formulirnya, bukan teks biasa.
            'mata_kuliah' => json_encode(['Algoritma dan Pemrograman', 'Basis Data']),
        ]);

        $lead = RplLead::latest('id')->first();

        $this->assertNotNull($lead, 'Prospek konversi tidak tersimpan.');
        $this->assertSame('unsia.my.id_konv', $lead->asal_kunjungan);

        // Kolom `sumber` menyebut FORMULIR-nya dan tidak boleh ikut berubah.
        $this->assertSame('RPL Konversi', $lead->sumber);
    }

    /*
    |--------------------------------------------------------------------------
    | Tampilan
    |--------------------------------------------------------------------------
    */

    public function test_asal_kunjungan_tampil_di_panel_callback(): void
    {
        $this->get('/?ref=unsia.my.id_reg');
        $this->isiFormulir();

        $this->actingAs(\App\Models\User::factory()->create(['role' => 'superadmin']))
            ->get(route('admin.callback.index'))
            ->assertOk()
            ->assertSee('unsia.my.id_reg');
    }

    public function test_asal_kunjungan_masuk_ke_kartu_telegram(): void
    {
        $this->get('/?ref=unsia.tubel');
        $this->isiFormulir();

        $teks = \App\Support\PesanCallback::teks(CallbackRequest::latest('id')->first());

        $this->assertStringContainsString('unsia.tubel', $teks);
    }

    public function test_kartu_telegram_tidak_memuat_baris_kosong_tanpa_asal(): void
    {
        $callback = CallbackRequest::create([
            'nama' => 'Tanpa Asal',
            'kontak' => '081234567890',
            'waktu_hubungi' => '10:00 - 12:00',
        ]);

        $callback->forceFill(['asal_kunjungan' => null])->save();

        // Satu baris kosong yang berulang di setiap kartu hanya mengajari orang
        // berhenti membaca bagian bawahnya.
        $this->assertStringNotContainsString('Dari:',
            \App\Support\PesanCallback::teks($callback->fresh()));
    }
}

<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Penolakan permintaan ganda di halaman Minta Dihubungi.
 *
 * Yang paling dijaga di sini: pemeriksaannya tidak boleh bisa dilewati hanya
 * dengan menulis nomor yang sama dengan cara berbeda. "0813-3333-1686" dan
 * "+62 813 3333 1686" adalah nomor yang sama, dan pemeriksaan yang
 * membandingkan teks apa adanya akan meloloskan keduanya — gagal tanpa
 * menimbulkan galat apa pun, yang berarti tidak akan pernah ketahuan sampai
 * daftarnya penuh baris kembar.
 */
class MintaDihubungiGandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('minta-dihubungi:127.0.0.1');
    }

    protected function data(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'telepon' => '0813-3333-1686',
            'email' => 'budi@contoh.id',
            'waktu_hubungi' => config('kontak.rentang_waktu')[0],
        ], $ganti);
    }

    protected function kirim(array $ganti = [])
    {
        return $this->post(route('minta-dihubungi.store'), $this->data($ganti));
    }

    // ------------------------------------------------------------ dasar

    public function test_permintaan_pertama_diterima(): void
    {
        $this->kirim()->assertSessionHas('success');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    public function test_nomor_sama_persis_ditolak(): void
    {
        $this->kirim();
        $this->kirim(['email' => 'lain@contoh.id'])->assertSessionHasErrors('telepon');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    public function test_email_sama_persis_ditolak(): void
    {
        $this->kirim();
        $this->kirim(['telepon' => '0812-9999-8888'])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    // ------------------------------------------- tidak bisa dilewati

    /**
     * Satu nomor, lima cara menulisnya. Semuanya harus ditolak.
     *
     * Inilah lubang yang paling mungkin terlewat: pemeriksaan terlihat jalan
     * karena menolak nomor yang diketik persis sama, padahal cukup satu tanda
     * hubung untuk menembusnya.
     */
    public function test_nomor_sama_dengan_penulisan_berbeda_tetap_ditolak(): void
    {
        $this->kirim(['telepon' => '0813-3333-1686']);

        $penulisan = [
            '+62 813 3333 1686',
            '62813 3333 1686',
            '081333331686',
            '0813.3333.1686',
            '(0813) 3333-1686',
        ];

        $lolos = [];
        foreach ($penulisan as $i => $nomor) {
            RateLimiter::clear('minta-dihubungi:127.0.0.1');

            $this->kirim(['telepon' => $nomor, 'email' => "orang{$i}@contoh.id"]);

            if (CallbackRequest::count() > 1) {
                $lolos[] = $nomor;
                CallbackRequest::query()->where('id', '>', 1)->delete();
            }
        }

        // Dikumpulkan dulu lalu diperiksa sekaligus: kalau tiga dari lima
        // penulisan tembus, laporan yang menyebut ketiganya jauh lebih berguna
        // daripada tes yang berhenti di yang pertama.
        $this->assertSame([], $lolos,
            "Penulisan nomor berikut lolos padahal nomornya sama:\n" . implode("\n", $lolos));

        $this->assertDatabaseCount('callback_requests', 1);
    }

    public function test_email_beda_huruf_besar_kecil_tetap_ditolak(): void
    {
        $this->kirim(['email' => 'budi@contoh.id']);

        $this->kirim(['telepon' => '0812-9999-8888', 'email' => 'BUDI@Contoh.ID'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    public function test_email_dengan_spasi_tepi_tetap_ditolak(): void
    {
        $this->kirim(['email' => 'budi@contoh.id']);

        $this->kirim(['telepon' => '0812-9999-8888', 'email' => '  budi@contoh.id  '])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    // --------------------------------------------- yang BOLEH masuk

    public function test_orang_lain_tetap_bisa_mengirim(): void
    {
        $this->kirim();

        $this->kirim(['telepon' => '0812-9999-8888', 'email' => 'ani@contoh.id'])
            ->assertSessionHas('success');

        $this->assertDatabaseCount('callback_requests', 2);
    }

    /**
     * Baris yang sudah dihapus admin membuka jalan untuk mengirim lagi.
     *
     * Itu satu-satunya jalan keluar bagi orang yang terlanjur terdaftar tetapi
     * belum pernah dihubungi, jadi harus benar-benar bekerja.
     */
    public function test_bisa_mengirim_lagi_setelah_barisnya_dihapus(): void
    {
        $this->kirim();
        CallbackRequest::query()->delete();

        RateLimiter::clear('minta-dihubungi:127.0.0.1');

        $this->kirim()->assertSessionHas('success');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    // ------------------------------------------------ kolom bakunya

    public function test_bentuk_baku_tersimpan_saat_menyimpan(): void
    {
        $this->kirim(['telepon' => '+62 813 3333 1686', 'email' => 'BUDI@Contoh.ID']);

        $this->assertDatabaseHas('callback_requests', [
            'kontak_normal' => '6281333331686',
            'email_normal' => 'budi@contoh.id',
        ]);
    }

    /**
     * Pembakuan dipasang pada peristiwa model, bukan di controller, supaya
     * tidak ada jalan masuk yang bisa melewatinya.
     */
    public function test_bentuk_baku_terisi_walau_dibuat_langsung(): void
    {
        CallbackRequest::create([
            'nama' => 'Ani',
            'kontak' => '0812 9999 8888',
            'email' => 'Ani@Contoh.ID',
            'waktu_hubungi' => config('kontak.rentang_waktu')[0],
        ]);

        $this->assertDatabaseHas('callback_requests', [
            'kontak_normal' => '6281299998888',
            'email_normal' => 'ani@contoh.id',
        ]);
    }

    /**
     * Baris lama menyimpan email di kolom kontak — form di beranda dulu
     * menerima nomor maupun email di satu isian. Email itu tetap harus
     * terdeteksi sebagai ganda.
     */
    public function test_email_di_kolom_kontak_lama_ikut_terdeteksi(): void
    {
        CallbackRequest::create([
            'nama' => 'Lama',
            'kontak' => 'Budi@Contoh.ID',
            'waktu_hubungi' => config('kontak.rentang_waktu')[0],
        ]);

        $this->kirim(['email' => 'budi@contoh.id'])->assertSessionHasErrors('email');
    }

    // ---------------------------------------------------- keamanan

    /**
     * Isian yang menyerupai perintah SQL diperlakukan sebagai teks biasa.
     *
     * Eloquent mengirim nilai sebagai binding terpisah dari perintahnya, jadi
     * isinya tidak pernah ikut dibaca sebagai SQL. Tes ini bukan membuktikan
     * teori itu, melainkan menjaga agar pemeriksaan ganda yang baru tidak
     * suatu saat ditulis ulang dengan merangkai teks.
     */
    public function test_isian_menyerupai_sql_tidak_merusak_apa_pun(): void
    {
        $this->kirim(['nama' => "Budi'); DROP TABLE callback_requests; --"]);

        $this->assertDatabaseCount('callback_requests', 1);
        $this->assertNotNull(DB::table('callback_requests')->first(),
            'Tabelnya hilang — isian diperlakukan sebagai perintah, bukan teks');
    }

    public function test_pemeriksaan_ganda_tidak_menghabiskan_jatah_pembatas(): void
    {
        $this->kirim();

        // Empat kali ditolak karena ganda. Kalau tiap penolakan ikut dihitung,
        // jatah lima per jam habis dan pesannya berubah menjadi "terlalu
        // banyak permintaan" — menyesatkan, sebab tidak ada satu pun yang
        // benar-benar terkirim.
        for ($i = 0; $i < 4; $i++) {
            $this->kirim(['email' => "lain{$i}@contoh.id"])
                ->assertSessionHasErrors('telepon');
        }

        $this->kirim(['telepon' => '0812-9999-8888', 'email' => 'ani@contoh.id'])
            ->assertSessionHas('success');
    }
}

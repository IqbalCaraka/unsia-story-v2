<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pencarian nama, nomor telepon, dan email di daftar permintaan callback.
 *
 * Tiga hal yang paling mudah rusak diam-diam dan karena itu dijaga di sini.
 *
 * 1. PENCARIAN NOMOR. Admin menyalin nomor dari WhatsApp sebagai
 *    "+62 813-3333-1686", sedangkan pengunjung mengetiknya "081333331686".
 *    Pencocokan teks apa adanya membuat pencarian nomor nyaris selalu gagal —
 *    dan gagalnya tidak terlihat seperti kerusakan, hanya seperti "datanya
 *    memang tidak ada".
 * 2. TANDA KURUNG PADA orWhere. Tanpa pembungkus where() tersendiri, satu nama
 *    yang cocok akan membatalkan batas waktunya, sehingga daftar "30 hari"
 *    memuat baris dari tahun lalu.
 * 3. KATA KUNCI SEBAGAI DATA, BUKAN PERINTAH. Nilainya dikirim sebagai
 *    parameter terikat, jadi kutip dan "OR 1=1" harus dicari sebagai huruf
 *    biasa, bukan dijalankan.
 */
class CallbackCariTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    protected function permintaan(array $atribut = [], ?string $waktuWib = null): CallbackRequest
    {
        $cb = CallbackRequest::create(array_merge([
            'nama' => 'Pengunjung',
            'kontak' => '081234567890',
            'email' => null,
            'tanggal_hubungi' => '2026-12-20',
            'waktu_hubungi' => '08:00 - 10:00',
            'status' => 'pending',
        ], $atribut));

        if ($waktuWib !== null) {
            $cb->forceFill([
                'created_at' => Carbon::parse($waktuWib, 'Asia/Jakarta')->utc(),
            ])->save();
        }

        return $cb;
    }

    protected function buka(array $parameter = [])
    {
        return $this->actingAs($this->admin())
            ->get(route('admin.callback.index', $parameter))
            ->assertStatus(200);
    }

    /** @return array<int, string> nama-nama yang tampil di daftar */
    protected function namaYangTampil(array $parameter = []): array
    {
        return $this->buka($parameter)
            ->viewData('callbacks')
            ->pluck('nama')
            ->all();
    }

    // -------------------------------------------------------------- nama

    public function test_mencari_sebagian_nama(): void
    {
        $this->permintaan(['nama' => 'Budi Santoso']);
        $this->permintaan(['nama' => 'Siti Aminah']);

        $this->assertSame(['Budi Santoso'], $this->namaYangTampil(['cari' => 'Santo']));
    }

    public function test_pencarian_nama_tidak_peduli_huruf_besar_kecil(): void
    {
        $this->permintaan(['nama' => 'Budi Santoso']);

        $this->assertSame(['Budi Santoso'], $this->namaYangTampil(['cari' => 'budi']));
        $this->assertSame(['Budi Santoso'], $this->namaYangTampil(['cari' => 'BUDI']));
    }

    // ------------------------------------------------------------- email

    public function test_mencari_email(): void
    {
        $this->permintaan(['nama' => 'Budi', 'email' => 'budi@contoh.id']);
        $this->permintaan(['nama' => 'Siti', 'email' => 'siti@lain.id']);

        $this->assertSame(['Budi'], $this->namaYangTampil(['cari' => 'budi@contoh']));
        $this->assertSame(['Siti'], $this->namaYangTampil(['cari' => 'lain.id']));
    }

    /**
     * Baris tanpa email tidak boleh menggagalkan pencarian baris lain.
     *
     * Kolom email boleh kosong — form di beranda tidak memintanya.
     */
    public function test_baris_tanpa_email_tidak_mengganggu(): void
    {
        $this->permintaan(['nama' => 'Tanpa Email', 'email' => null]);
        $this->permintaan(['nama' => 'Punya Email', 'email' => 'ada@contoh.id']);

        $this->assertSame(['Punya Email'], $this->namaYangTampil(['cari' => 'ada@contoh.id']));
        $this->assertSame(['Tanpa Email'], $this->namaYangTampil(['cari' => 'Tanpa']));
    }

    // ------------------------------------------------------------- nomor

    /**
     * Satu nomor yang sama, ditulis berbeda, harus tetap ketemu.
     *
     * Inilah alasan utama kolom kontak_normal ada. Kalau pencocokannya kembali
     * ke kolom kontak apa adanya, seluruh kasus di bawah ini gagal — dan
     * gagalnya senyap.
     */
    public function test_mencari_nomor_yang_ditulis_dengan_bentuk_berbeda(): void
    {
        $this->permintaan(['nama' => 'Budi', 'kontak' => '081333331686']);

        $bentuk = [
            '081333331686',
            '0813-3333-1686',
            '+62 813 3333 1686',
            '62813-3333-1686',
            '813 3333 1686',
            '(0813) 33331686',
        ];

        $gagal = [];
        foreach ($bentuk as $b) {
            if ($this->namaYangTampil(['cari' => $b]) !== ['Budi']) {
                $gagal[] = $b;
            }
        }

        $this->assertSame([], $gagal,
            "Bentuk penulisan nomor ini tidak menemukan pemiliknya:\n".implode("\n", $gagal));
    }

    /**
     * Nomor yang TERSIMPAN dalam bentuk berhias pun harus ketemu saat dicari
     * dengan angka polos. Baris lama menyimpan apa pun yang diketik pengunjung.
     */
    public function test_nomor_tersimpan_berhias_ketemu_dengan_angka_polos(): void
    {
        $this->permintaan(['nama' => 'Budi', 'kontak' => '+62 813-3333-1686']);

        $this->assertSame(['Budi'], $this->namaYangTampil(['cari' => '081333331686']));
    }

    public function test_mencari_beberapa_angka_terakhir_nomor(): void
    {
        $this->permintaan(['nama' => 'Budi', 'kontak' => '081333331686']);
        $this->permintaan(['nama' => 'Siti', 'kontak' => '081299990000']);

        $this->assertSame(['Budi'], $this->namaYangTampil(['cari' => '331686']));
    }

    /**
     * "0" atau "62" saja bukan pencarian nomor.
     *
     * Keduanya adalah awalan yang dimiliki hampir setiap nomor Indonesia.
     * Kalau awalan itu ikut dicocokkan ke kolom bakunya, mengetik "62" akan
     * memulangkan seluruh isi tabel — hasil yang terlihat seperti pencarian
     * yang berhasil, padahal tidak menyaring apa pun.
     */
    public function test_awalan_saja_tidak_dianggap_pencarian_nomor(): void
    {
        // Angka "62" tidak ada di dalam teks nomor ini, tetapi ADA di bentuk
        // bakunya (628133331686). Jadi kalau tes ini gagal, penyebabnya pasti
        // kolom bakunya ikut dicocokkan dengan awalan.
        $this->permintaan(['nama' => 'Budi', 'kontak' => '081333331686']);

        $this->assertSame([], $this->namaYangTampil(['cari' => '62']));
    }

    // ------------------------------------- hubungan dengan penyaring waktu

    /**
     * Pencarian TIDAK boleh membatalkan batas waktu.
     *
     * Ini kerusakan yang paling mungkin muncul lagi: cukup satu orWhere yang
     * lupa dibungkus, dan rentang "30 hari" diam-diam menampilkan baris dari
     * tahun lalu — dengan tombol rentangnya tetap menyala seolah berlaku.
     *
     * DICOBA DENGAN TIGA JENIS KATA KUNCI, dan itu bukan kelebihan. Kata kunci
     * yang cocok lewat kolom PERTAMA tidak bisa membuktikan apa-apa: tanpa
     * kurung pun, baris di luar rentang tetap tersaring oleh batas waktu yang
     * kebetulan berdiri di depan kolom pertama itu. Yang membuka kedoknya
     * hanya kata kunci yang cocok lewat kolom KEDUA dan seterusnya — email dan
     * nomor.
     */
    public function test_pencarian_tidak_membatalkan_rentang_tanggal(): void
    {
        $sama = ['kontak' => '081333331686', 'email' => 'budi@contoh.id'];

        $this->permintaan(['nama' => 'Budi Baru'] + $sama,
            Carbon::now('Asia/Jakarta')->subDays(3)->toDateTimeString());
        $this->permintaan(['nama' => 'Budi Lama'] + $sama,
            Carbon::now('Asia/Jakarta')->subDays(200)->toDateTimeString());

        $kataKunci = [
            'nama' => 'Budi',
            'email' => 'budi@contoh.id',
            'nomor' => '0813-3333-1686',
        ];

        foreach ($kataKunci as $jenis => $kata) {
            $this->assertSame(['Budi Baru'],
                $this->namaYangTampil(['cari' => $kata, 'rentang' => '30']),
                "Mencari lewat {$jenis} menembus batas waktu: baris dari 200 hari lalu ikut muncul "
                .'di rentang 30 hari. Penyebabnya orWhere yang tidak dibungkus where() tersendiri.');

            // Tanpa penyaring waktu keduanya memang harus muncul. Tanpa
            // pemeriksaan ini, assert di atas bisa lolos hanya karena
            // pencariannya sendiri rusak dan tidak menemukan apa pun.
            $this->assertEqualsCanonicalizing(['Budi Baru', 'Budi Lama'],
                $this->namaYangTampil(['cari' => $kata]),
                "Mencari lewat {$jenis} tidak menemukan kedua barisnya");
        }
    }

    public function test_pencarian_ikut_menyaring_ringkasan_dan_grafik(): void
    {
        $this->permintaan(['nama' => 'Budi', 'status' => 'contacted'], '2026-12-01 09:00');
        $this->permintaan(['nama' => 'Siti'], '2026-12-02 09:00');
        $this->permintaan(['nama' => 'Andi'], '2026-12-03 09:00');

        $halaman = $this->buka(['cari' => 'Budi']);

        $ringkasan = $halaman->viewData('ringkasan');
        $this->assertSame(1, $ringkasan['total'], 'Kartu ringkasan harus ikut disaring');
        $this->assertSame(1, $ringkasan['sudah']);
        $this->assertSame(0, $ringkasan['belum']);

        $totalBulanan = collect($halaman->viewData('bulanan'))->sum('total');
        $this->assertSame(1, $totalBulanan, 'Grafik bulanan harus ikut disaring');

        $totalWaktu = collect($halaman->viewData('perWaktu'))->sum('jumlah');
        $this->assertSame(1, $totalWaktu, 'Grafik rentang waktu harus ikut disaring');
    }

    // ------------------------------------------------- kata kunci kosong

    public function test_kata_kunci_kosong_menampilkan_semua(): void
    {
        $this->permintaan(['nama' => 'Budi']);
        $this->permintaan(['nama' => 'Siti']);

        $this->assertCount(2, $this->namaYangTampil());
        $this->assertCount(2, $this->namaYangTampil(['cari' => '']));
        $this->assertCount(2, $this->namaYangTampil(['cari' => '   ']),
            'Spasi saja bukan kata kunci; tanpa trim, pencariannya mencari spasi');
    }

    // ------------------------------------------------------------ keamanan

    /**
     * Kata kunci diperlakukan sebagai data yang dicari, bukan sebagai perintah.
     *
     * Yang diperiksa bukan sekadar "halamannya tidak error": barisnya harus
     * tetap utuh sesudahnya. Perintah yang terlanjur berjalan bisa saja
     * memulangkan halaman 200 sambil menghapus isi tabel.
     */
    public function test_kata_kunci_berisi_sql_tidak_dijalankan(): void
    {
        $this->permintaan(['nama' => 'Budi']);
        $this->permintaan(['nama' => 'Siti']);

        $jahat = [
            "' OR '1'='1",
            "'; DROP TABLE callback_requests; --",
            '1 OR 1=1',
            "\" UNION SELECT * FROM users --",
        ];

        foreach ($jahat as $kata) {
            $this->assertSame([], $this->namaYangTampil(['cari' => $kata]),
                "Kata kunci \"{$kata}\" seharusnya tidak cocok dengan baris mana pun");

            $this->assertSame(2, CallbackRequest::count(),
                "Tabel berubah setelah mencari \"{$kata}\" — berarti isinya ikut dijalankan");
        }
    }

    /** Kata kunci tidak boleh tembus sebagai HTML ke halaman. */
    public function test_kata_kunci_tidak_tembus_sebagai_html(): void
    {
        $this->permintaan(['nama' => 'Budi']);

        $html = $this->buka(['cari' => '"><script>alert(1)</script>'])->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    /**
     * Kata kunci yang kepanjangan dipotong, bukan menggagalkan halaman.
     *
     * Penyaring di sini dikendalikan lewat alamat URL, yang bisa diketik,
     * disalin, atau terbawa dari tautan lama. Halaman panel yang tidak bisa
     * dibuka sama sekali jauh lebih merepotkan daripada pencarian yang
     * hasilnya kosong.
     */
    public function test_kata_kunci_sangat_panjang_tidak_menggagalkan_halaman(): void
    {
        $this->permintaan(['nama' => 'Budi']);

        $this->buka(['cari' => str_repeat('a', 5000)]);
    }

    // ---------------------------------------- kata kunci ikut terbawa

    public function test_kata_kunci_terbawa_setelah_menandai_sudah_dihubungi(): void
    {
        $cb = $this->permintaan(['nama' => 'Budi']);

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.contacted', ['id' => $cb->id, 'cari' => 'Budi']))
            ->assertRedirect(route('admin.callback.index', ['cari' => 'Budi']));
    }

    public function test_kata_kunci_terbawa_setelah_menghapus(): void
    {
        $cb = $this->permintaan(['nama' => 'Budi']);

        $this->actingAs($this->admin())
            ->delete(route('admin.callback.destroy', ['id' => $cb->id, 'cari' => 'Budi']))
            ->assertRedirect(route('admin.callback.index', ['cari' => 'Budi']));
    }

    /**
     * Tombol aksi membawa penyaringnya di alamat tujuan.
     *
     * penyaringAktif() di controller membaca penyaring DARI PERMINTAAN yang
     * masuk. Kalau formulir tombolnya mengirim ke alamat polos, yang dibaca
     * selalu kosong — fungsinya ada, tetapi tidak pernah menerima apa pun.
     */
    public function test_tombol_aksi_membawa_kata_kunci_di_alamatnya(): void
    {
        $this->permintaan(['nama' => 'Budi']);

        $html = $this->buka(['cari' => 'Budi'])->getContent();

        $this->assertMatchesRegularExpression(
            '#<form action="[^"]*/admin/callback/\d+/contacted\?[^"]*cari=Budi#',
            $html,
            'Tombol "sudah dihubungi" tidak membawa kata kunci, jadi pencariannya hilang setelah diklik'
        );
    }

    public function test_kata_kunci_terbawa_di_tautan_paginasi(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            $this->permintaan(['nama' => "Budi {$i}"]);
        }

        $html = $this->buka(['cari' => 'Budi'])->getContent();

        $this->assertStringContainsString('cari=Budi', $html,
            'Tautan halaman berikutnya harus membawa kata kunci; tanpa itu halaman 2 memuat seluruh data');
    }

    // ---------------------------------------------------------- tampilan

    public function test_kotak_pencarian_tampil_dan_mengingat_isinya(): void
    {
        $this->permintaan(['nama' => 'Budi']);

        $this->buka()
            ->assertSee('name="cari"', false)
            ->assertSee('Cari nama, nomor, atau email');

        $this->buka(['cari' => 'Budi'])
            ->assertSee('value="Budi"', false);
    }

    public function test_pesan_kosong_dibedakan_saat_mencari(): void
    {
        $this->permintaan(['nama' => 'Budi']);

        $this->buka(['cari' => 'tidakada'])
            ->assertSee('Tidak ada yang cocok')
            ->assertDontSee('Belum ada permintaan callback');

        CallbackRequest::query()->delete();

        $this->buka()
            ->assertSee('Belum ada permintaan callback')
            ->assertDontSee('Tidak ada yang cocok');
    }
}

<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\User;
use App\Support\Telepon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman Minta Dihubungi.
 *
 * Form di beranda tetap ada dan tidak diubah perilakunya; halaman ini
 * menanyakan lebih lengkap — nomor telepon dan email terpisah — dan punya
 * alamatnya sendiri supaya bisa ditautkan dari mana pun.
 */
class MintaDihubungiTest extends TestCase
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
            'telepon' => '0812 3456 7890',
            'email' => 'budi@contoh.id',
            'waktu_hubungi' => '10:00 - 12:00',
        ], $ganti);
    }

    // ---------- Halaman ----------

    public function test_halaman_bisa_dibuka_tanpa_login(): void
    {
        $this->get(route('minta-dihubungi'))
            ->assertStatus(200)
            ->assertSee('Minta Dihubungi');
    }

    public function test_halaman_memuat_keempat_isian(): void
    {
        $html = $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent();

        foreach (['name="nama"', 'name="telepon"', 'name="email"', 'name="waktu_hubungi"'] as $isian) {
            $this->assertStringContainsString($isian, $html, "Isian {$isian} tidak ada di formulir");
        }
    }

    /**
     * Pilihan di dropdown harus sama dengan yang diterima server. Dua daftar
     * kembar pasti akan berbeda suatu saat, dan akibatnya pengunjung memilih
     * jam yang justru ditolak servernya sendiri.
     */
    public function test_pilihan_rentang_waktu_diambil_dari_config(): void
    {
        $html = $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent();

        preg_match('#<select[^>]*id="waktu_hubungi".*?</select>#s', $html, $pilihan);

        $this->assertNotEmpty($pilihan, 'Dropdown rentang waktu tidak ditemukan');

        preg_match_all('#<option value="([^"]*)"#', $pilihan[0], $cocok);

        $this->assertSame(
            array_merge([''], config('kontak.rentang_waktu')),
            $cocok[1],
            'Pilihan rentang waktu harus sama dengan config, diawali pilihan kosong'
        );
    }

    /** Jalan pintas WhatsApp harus ada, untuk yang tidak mau menunggu. */
    public function test_halaman_menawarkan_whatsapp_langsung(): void
    {
        $this->get(route('minta-dihubungi'))
            ->assertStatus(200)
            ->assertSee('wa.me/'.config('kontak.cs.wa'), false)
            ->assertSee(config('kontak.cs.telepon'));
    }

    // ---------- Pengiriman ----------

    public function test_permintaan_tersimpan(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('minta-dihubungi'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('callback_requests', [
            'nama' => 'Budi Santoso',
            'kontak' => '0812 3456 7890',
            'email' => 'budi@contoh.id',
            'waktu_hubungi' => '10:00 - 12:00',
            'status' => 'pending',
        ]);
    }

    /**
     * Tanggal tidak ditanyakan di halaman ini, jadi harus tetap kosong —
     * bukan diisi hari ini. Mengisinya sendiri berarti mengarang janji yang
     * tidak pernah dibuat pengunjung.
     */
    public function test_tanggal_dibiarkan_kosong(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data());

        $this->assertNull(CallbackRequest::firstOrFail()->tanggal_hubungi);
    }

    #[DataProvider('isianWajib')]
    public function test_isian_wajib_ditolak_kalau_kosong(string $kolom): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data([$kolom => '']))
            ->assertSessionHasErrors($kolom);

        $this->assertDatabaseCount('callback_requests', 0);
    }

    public static function isianWajib(): array
    {
        return [
            'nama' => ['nama'],
            'nomor HP' => ['telepon'],
            'email' => ['email'],
            'rentang waktu' => ['waktu_hubungi'],
        ];
    }

    public function test_email_harus_berbentuk_email(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('callback_requests', 0);
    }

    /**
     * Daftar rentangnya tertutup. Nilai di luar daftar bukan pilihan yang sah
     * melainkan kiriman yang dipalsukan — dropdown tidak pernah menawarkannya.
     */
    public function test_rentang_di_luar_daftar_ditolak(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data(['waktu_hubungi' => '03:00 - 04:00']))
            ->assertSessionHasErrors('waktu_hubungi');

        $this->assertDatabaseCount('callback_requests', 0);
    }

    /**
     * Nomor yang bentuknya lolos tetapi bukan nomor mana pun tetap ditolak.
     * Baris yang tidak bisa dihubungi hanya membuang waktu admin.
     */
    #[DataProvider('nomorTidakMasukAkal')]
    public function test_nomor_yang_tidak_masuk_akal_ditolak(string $nomor): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data(['telepon' => $nomor]))
            ->assertSessionHasErrors('telepon');

        $this->assertDatabaseCount('callback_requests', 0);
    }

    public static function nomorTidakMasukAkal(): array
    {
        return [
            'terlalu pendek' => ['08123'],
            'hanya tanda baca' => ['+-- () '],
            'terlalu panjang' => ['0812345678901234567'],
            'berisi huruf' => ['0812ABCD5678'],
        ];
    }

    /**
     * Isian nomor menolak huruf sejak diketik, bukan baru setelah dikirim.
     *
     * Aturan di server sudah menolaknya, tetapi penolakan itu baru terbaca di
     * layar berikutnya. Penyaring di peramban membuat kekeliruannya tidak
     * pernah sempat terjadi.
     *
     * Yang bisa diperiksa dari sini hanya keberadaan ketiga bagiannya -
     * rangkaian tes ini tidak menjalankan JavaScript. Perhitungan letak kursor
     * sudah diperiksa terpisah terhadap delapan bentuk masukan.
     */
    public function test_isian_nomor_menyaring_bukan_angka_saat_diketik(): void
    {
        $html = $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent();

        $isian = $this->xpath($html)->query('//input[@name="telepon"]');

        $this->assertSame(1, $isian->length);
        $this->assertTrue(
            $isian->item(0)->hasAttribute('data-hanya-angka'),
            'Isian nomor harus ditandai supaya penyaring bersama mengenalinya'
        );

        // Penyaringnya sendiri datang dari layout, bukan dari halaman ini.
        $this->assertStringContainsString('[data-hanya-angka]', $html);
    }

    /**
     * Papan tuts angka di ponsel, dan selectionStart tetap terbaca.
     *
     * type="number" memenuhi yang pertama tetapi melanggar yang kedua: peramban
     * menolak membaca posisi kursor pada isian bertipe itu, sehingga penyaring
     * di atas tidak bisa mengembalikan kursor ke tempatnya.
     */
    public function test_isian_nomor_memakai_papan_tuts_angka(): void
    {
        $isian = $this->xpath(
            $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent()
        )->query('//input[@name="telepon"]');

        $this->assertSame(1, $isian->length);
        $this->assertSame('tel', $isian->item(0)->getAttribute('type'));
        $this->assertSame('numeric', $isian->item(0)->getAttribute('inputmode'));
    }

    /**
     * Tanpa pattern="[0-9]*" dengan sengaja.
     *
     * Server menerima "+62 812 3456 7890", dan atribut itu akan membuat
     * peramban menghadang bentuk tersebut pada pengunjung yang JavaScript-nya
     * mati - menolak nomor yang sebenarnya sah, demi aturan yang sudah
     * dikerjakan penyaring di atas.
     */
    public function test_isian_nomor_tidak_menghadang_bentuk_yang_diterima_server(): void
    {
        $isian = $this->xpath(
            $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent()
        )->query('//input[@name="telepon"]');

        $this->assertFalse($isian->item(0)->hasAttribute('pattern'));
    }

    /** Beragam cara menulis nomor tetap diterima — yang penting bisa dihubungi. */
    #[DataProvider('nomorYangSah')]
    public function test_nomor_boleh_ditulis_beragam(string $nomor): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data(['telepon' => $nomor]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('callback_requests', ['kontak' => $nomor]);
    }

    public static function nomorYangSah(): array
    {
        return [
            'nol di depan' => ['081234567890'],
            'dengan spasi' => ['0812 3456 7890'],
            'dengan strip' => ['0812-3456-7890'],
            'kode negara' => ['+62 812 3456 7890'],
            'tanpa nol' => ['81234567890'],
        ];
    }

    // ---------- Pembatasan ----------

    /**
     * Form ini terbuka tanpa login dan isinya masuk ke daftar kerja admin,
     * jadi tanpa pembatasan satu orang bisa memenuhi daftar itu dengan ratusan
     * baris dalam hitungan menit.
     */
    public function test_permintaan_dibatasi_per_perangkat(): void
    {
        // Nomor DAN emailnya dibuat berbeda tiap kali. Kalau salah satunya
        // diulang, yang menahan kiriman kedua adalah penolakan permintaan
        // ganda, bukan pembatas laju — dan tes ini akan tetap hijau tanpa
        // pernah benar-benar menguji pembatasnya.
        foreach (range(1, 5) as $i) {
            $this->post(route('minta-dihubungi.store'), $this->data([
                'telepon' => '08123456700' . $i,
                'email' => "budi{$i}@contoh.id",
            ]))->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('callback_requests', 5);

        $this->post(route('minta-dihubungi.store'), $this->data([
            'telepon' => '081234567006',
            'email' => 'budi6@contoh.id',
        ]))->assertSessionHas('error');

        $this->assertDatabaseCount('callback_requests', 5);
    }

    /**
     * Pembatasnya hanya dihitung untuk kiriman yang sah. Kalau kiriman yang
     * ditolak validasi ikut menghabiskan jatah, salah ketik beberapa kali saja
     * sudah mengunci orang itu selama sejam.
     */
    public function test_kiriman_yang_gagal_validasi_tidak_menghabiskan_jatah(): void
    {
        foreach (range(1, 8) as $i) {
            $this->post(route('minta-dihubungi.store'), $this->data(['email' => 'salah']));
        }

        $this->post(route('minta-dihubungi.store'), $this->data())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('callback_requests', 1);
    }

    // ---------- Menu ----------

    public function test_menu_minta_dihubungi_ada_di_navbar(): void
    {
        $html = $this->get(route('home'))->assertStatus(200)->getContent();

        $this->assertStringContainsString(route('minta-dihubungi'), $html);
        $this->assertStringContainsString('Minta Dihubungi', $html);
    }

    /**
     * Menunya diberi blok warna sendiri, bukan tampil sama dengan menu lain.
     *
     * Diperiksa di dalam masing-masing menu, bukan di seluruh halaman: menu
     * desktop dan menu ponsel adalah dua daftar terpisah, dan mencari kelasnya
     * di mana saja akan lulus walau salah satunya kehilangan penanda itu.
     */
    public function test_menu_minta_dihubungi_diberi_warna_khusus(): void
    {
        $html = $this->get(route('home'))->assertStatus(200)->getContent();

        // Yang diperiksa warnanya benar-benar diterapkan pada kelas itu, bukan
        // sekadar ada tulisan ".menu-sorot" di suatu tempat. Aturan :hover juga
        // memuat pemilih yang sama, sehingga memeriksa pemilihnya saja akan
        // lulus walau aturan warna utamanya sudah hilang.
        $this->assertMatchesRegularExpression(
            '/#main-menu\s+\.menu-sorot\s*>\s*a\s*\{[^}]*background-color:\s*#f0c040/i',
            $html,
            'Menu Minta Dihubungi harus diberi blok warna kuning UNSIA di navbar desktop'
        );

        $this->assertMatchesRegularExpression(
            '/\.mobile_menu\s+\.menu-sorot\s*>\s*a\s*\{[^}]*border-left:[^;]*#f0c040/i',
            $html,
            'Di menu ponsel penandanya berupa garis warna, bukan blok penuh'
        );

        preg_match('#<nav id="main-menu">.*?</nav>#s', $html, $desktop);
        $this->assertNotEmpty($desktop, 'Menu desktop tidak ditemukan');
        $this->assertMatchesRegularExpression(
            '#<li class="menu-sorot">\s*<a[^>]*>\s*Minta Dihubungi#',
            $desktop[0],
            'Menu Minta Dihubungi di navbar desktop harus memakai kelas menu-sorot'
        );

        preg_match('#<ul class="mobile_menu">.*?</ul>\s*</div>#s', $html, $ponsel);
        $this->assertNotEmpty($ponsel, 'Menu ponsel tidak ditemukan');
        $this->assertMatchesRegularExpression(
            '#<li class="menu-sorot">\s*<a[^>]*>\s*Minta Dihubungi#',
            $ponsel[0],
            'Menu Minta Dihubungi di menu ponsel harus memakai kelas menu-sorot'
        );
    }

    // ---------- Beranda mengarahkan ke sini, tidak lagi punya formnya sendiri ----------

    /**
     * Beranda dulu memuat formnya sendiri. Sekarang hanya mengarahkan ke sini.
     *
     * Alasannya bukan teknis melainkan pengukuran: dengan dua form di dua
     * halaman, konversi iklan terpecah dan sulit dibaca. Satu pintu masuk
     * membuat angkanya bisa dipercaya.
     */
    public function test_beranda_mengarahkan_ke_halaman_minta_dihubungi(): void
    {
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('href="'.route('minta-dihubungi').'"', false);
    }

    public function test_beranda_tidak_lagi_memuat_formnya_sendiri(): void
    {
        $html = $this->get(route('home'))->assertStatus(200)->getContent();

        // Kalau formnya kembali tanpa disengaja, calon mahasiswa yang
        // mengisinya di beranda tidak akan terhitung sebagai konversi, sebab
        // pixel hanya menyala di halaman Minta Dihubungi.
        foreach (['callbackForm', 'name="tanggal_hubungi"', 'id="cbMsg"'] as $sisa) {
            $this->assertStringNotContainsString($sisa, $html,
                "Beranda masih memuat sisa form lama: {$sisa}");
        }
    }

    /**
     * Rute /api/callback sengaja dibiarkan hidup walau tidak ada lagi
     * tampilan yang memakainya, supaya kiriman dari sumber luar — iklan lama,
     * halaman pendaratan yang masih beredar — tidak mendadak gagal.
     *
     * Kalau kelak dipastikan tidak ada lagi yang memakainya, rute ini
     * sebaiknya dibuang: endpoint tulis yang terbuka tapi tak terlihat dari
     * mana pun adalah sasaran spam yang tidak pernah diperhatikan orang.
     */
    public function test_endpoint_lama_masih_menerima_kiriman(): void
    {
        $this->postJson(route('api.callback'), [
            'nama' => 'Siti Aminah',
            'kontak' => '081299998888',
            'tanggal_hubungi' => now()->toDateString(),
            'waktu_hubungi' => '14:00 - 16:00',
        ])->assertStatus(201);

        $this->assertDatabaseHas('callback_requests', ['nama' => 'Siti Aminah']);
    }

    public function test_rentang_di_luar_daftar_ditolak_juga_di_form_beranda(): void
    {
        $this->postJson(route('api.callback'), [
            'nama' => 'Siti',
            'kontak' => '081299998888',
            'tanggal_hubungi' => now()->toDateString(),
            'waktu_hubungi' => '03:00 - 04:00',
        ])->assertStatus(422);

        $this->assertDatabaseCount('callback_requests', 0);
    }

    // ---------- Panel admin ----------

    public function test_panel_admin_menampilkan_email_dan_nomor(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data());

        $admin = User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super', 'email' => 'super@unsia.my.id',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.callback.index'))
            ->assertStatus(200)
            ->assertSee('budi@contoh.id')
            ->assertSee('0812 3456 7890')
            // Nomor berawalan nol harus jadi tautan wa.me berkode negara.
            ->assertSee('wa.me/6281234567890', false);
    }

    /**
     * Permintaan dari halaman ini tidak punya tanggal. Harus tampil "—", bukan
     * tanggal hari ini: Carbon::parse(null) memulangkan hari ini, sehingga
     * baris tanpa tanggal akan terbaca seolah dijanjikan hari ini.
     */
    public function test_panel_admin_tidak_mengarang_tanggal_yang_kosong(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data());

        $admin = User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super', 'email' => 'super@unsia.my.id',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.callback.index'))
            ->assertStatus(200)
            ->assertDontSee(now()->format('d M Y'));
    }

    /** Isian kontak yang berupa email tidak boleh dijadikan tautan WhatsApp. */
    public function test_kontak_berupa_email_tidak_dijadikan_tautan_wa(): void
    {
        CallbackRequest::create([
            'nama' => 'Andi',
            'kontak' => 'andi2024@contoh.id',
            'tanggal_hubungi' => now(),
            'waktu_hubungi' => '08:00 - 10:00',
        ]);

        $admin = User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super', 'email' => 'super@unsia.my.id',
        ]);

        $html = $this->actingAs($admin)
            ->get(route('admin.callback.index'))
            ->assertStatus(200)
            ->assertSee('andi2024@contoh.id')
            ->getContent();

        // Isi selnya diperiksa, bukan sekadar ketiadaan satu URL tertentu.
        //
        // Membiarkan tautannya dibuat untuk apa pun menghasilkan <a href="">
        // — tautan kosong yang tidak memuat "wa.me" sama sekali, sehingga
        // pemeriksaan atas URL itu lulus padahal yang tampil tetap tautan
        // rusak yang mengaku bisa membuka WhatsApp.
        preg_match('#<td data-label="Kontak">(.*?)</td>#s', $html, $sel);

        $this->assertNotEmpty($sel, 'Sel kontak tidak ditemukan');
        $this->assertStringNotContainsString('<a ', $sel[1],
            'Isian kontak yang berupa email tidak boleh dijadikan tautan apa pun');
    }

    // ---------- Pembantu nomor telepon ----------

    #[DataProvider('bentukNomor')]
    public function test_nomor_dirapikan_ke_bentuk_internasional(?string $masukan, ?string $harapan): void
    {
        $this->assertSame($harapan, Telepon::internasional($masukan));
    }

    public static function bentukNomor(): array
    {
        return [
            'nol di depan' => ['081234567890', '6281234567890'],
            'dengan strip' => ['0812-3456-7890', '6281234567890'],
            'plus kode negara' => ['+62 812 3456 7890', '6281234567890'],
            'sudah bersih' => ['6281234567890', '6281234567890'],
            'tanpa nol' => ['81234567890', '6281234567890'],
            'kosong' => ['', null],
            'null' => [null, null],
            'terlalu pendek' => ['0812', null],
            'bukan nomor' => ['nama@contoh.id', null],
        ];
    }

    // ---------- Konversi Meta Pixel ----------

    /**
     * Konversi hanya dihitung setelah permintaan benar-benar tersimpan.
     *
     * Memasang fbq('track','CompleteRegistration') saat halaman dimuat akan
     * menghitung setiap pengunjung yang sekadar membuka halaman sebagai
     * konversi. Angka iklannya jadi tidak bisa dipakai mengambil keputusan,
     * dan kekeliruan itu tidak kelihatan dari layar — hanya dari laporan Meta
     * yang angkanya kelewat bagus.
     */
    public function test_konversi_tidak_dihitung_saat_halaman_sekadar_dibuka(): void
    {
        $this->get(route('minta-dihubungi'))
            ->assertStatus(200)
            ->assertDontSee('CompleteRegistration');
    }

    public function test_konversi_dihitung_setelah_kiriman_berhasil(): void
    {
        $this->post(route('minta-dihubungi.store'), $this->data())
            ->assertRedirect(route('minta-dihubungi'));

        // Nomor dan email dua-duanya diganti: kiriman kedua harus benar-benar
        // berhasil, sebab yang diuji adalah penanda konversi setelah berhasil.
        $this->followingRedirects()
            ->post(route('minta-dihubungi.store'), $this->data([
                'telepon' => '0812 9999 8888',
                'email' => 'orangkedua@contoh.id',
            ]))
            ->assertStatus(200)
            ->assertSee('CompleteRegistration');
    }

    /**
     * Kiriman yang ditolak validasi bukan konversi. Tanpa penjagaan ini,
     * satu orang yang salah isi lalu mencoba berkali-kali akan terhitung
     * sebagai beberapa konversi sekaligus.
     */
    public function test_konversi_tidak_dihitung_saat_kiriman_gagal(): void
    {
        // from() wajib: tanpa header referer, back() mendarat di beranda dan
        // tes ini lulus hanya karena beranda memang tidak pernah memuat
        // penanda konversinya - bukan karena kiriman gagal tidak dihitung.
        $this->from(route('minta-dihubungi'))
            ->followingRedirects()
            ->post(route('minta-dihubungi.store'), $this->data(['nama' => '']))
            ->assertStatus(200)
            ->assertSee('Minta Dihubungi')
            ->assertDontSee('CompleteRegistration');
    }

    /** Pixel dasarnya tetap termuat di setiap halaman, seperti seharusnya. */
    public function test_pixel_dasar_tetap_ada_di_halamannya(): void
    {
        $this->get(route('minta-dihubungi'))
            ->assertStatus(200)
            ->assertSee('fbq(', false)
            ->assertSee("fbq('track', 'PageView')", false);
    }

    // ---------- Langkah berikutnya: portal PMB ----------

    /** Halaman sesudah satu kiriman berhasil, sebagai HTML mentah. */
    private function htmlSukses(): string
    {
        return $this->followingRedirects()
            ->post(route('minta-dihubungi.store'), $this->data())
            ->assertStatus(200)
            ->getContent();
    }

    /** Halaman sesudah kiriman berhasil, sebagai teks tanpa tag. */
    private function teksSukses(): string
    {
        return preg_replace('/\s+/', ' ', strip_tags($this->htmlSukses()));
    }

    private function xpath(string $html): \DOMXPath
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        return new \DOMXPath($dom);
    }

    /** Modal dua pilihan sebagai simpul, apa pun keadaan tampilnya. */
    private function simpulLanjut(string $html): \DOMElement
    {
        $simpul = $this->xpath($html)->query('//div[@data-lanjut-pmb]');

        $this->assertSame(1, $simpul->length, 'Modal lanjut daftar harus ada tepat satu');

        return $simpul->item(0);
    }

    /**
     * Orang yang baru membuka halaman tidak diarahkan keluar dari situs.
     *
     * Mengirimnya lebih dulu ke portal kampus berarti melepas satu-satunya
     * kesempatan mendapatkan kontaknya - dia pergi, dan kalau di sana dia
     * berhenti di tengah jalan, tidak ada yang bisa menghubunginya lagi.
     *
     * Yang diperiksa penanda `data-buka-otomatis`, bukan ada-tidaknya teks:
     * modalnya memang selalu dirender, dan yang membedakan hanya apakah ia
     * dibuka sendiri saat halaman selesai dimuat.
     */
    public function test_ajakan_daftar_pmb_tidak_terbuka_sebelum_pengunjung_berbuat_apa_pun(): void
    {
        $modal = $this->simpulLanjut(
            $this->get(route('minta-dihubungi'))->assertStatus(200)->getContent()
        );

        $this->assertFalse(
            $modal->hasAttribute('data-buka-otomatis'),
            'Modal tidak boleh terbuka sendiri di halaman yang sekadar dibuka'
        );
    }

    /** Kiriman yang ditolak validasi belum menghasilkan kontak apa pun. */
    public function test_ajakan_daftar_pmb_tidak_terbuka_saat_kiriman_gagal(): void
    {
        // from() memasang header referer. Tanpa itu back() tidak tahu harus
        // pulang ke mana dan mendarat di beranda, sehingga tesnya memeriksa
        // halaman yang sama sekali berbeda - dan lulus tanpa menguji apa pun.
        $html = $this->from(route('minta-dihubungi'))
            ->followingRedirects()
            ->post(route('minta-dihubungi.store'), $this->data(['nama' => '']))
            ->assertStatus(200)
            ->getContent();

        $this->assertFalse($this->simpulLanjut($html)->hasAttribute('data-buka-otomatis'));
    }

    public function test_ajakan_daftar_pmb_terbuka_setelah_kiriman_berhasil(): void
    {
        $html = $this->htmlSukses();
        $modal = $this->simpulLanjut($html);

        $this->assertTrue(
            $modal->hasAttribute('data-buka-otomatis'),
            'Modal harus terbuka sendiri sesudah formulir terkirim'
        );

        $this->assertStringContainsString('Lanjut daftar ke', $modal->textContent);

        // Pembukaannya memang dikerjakan, bukan sekadar ditandai.
        $this->assertStringContainsString('bootstrap.Modal.getOrCreateInstance', $html);
    }

    /**
     * Modal menawarkan DUA jalan yang setara, bukan satu.
     *
     * Yang kedua ada karena sebagian orang tidak ingin menunggu ditelepon.
     * Tanpa pilihan itu mereka menutup modalnya dan pergi - dan kepergian
     * seperti itu tidak meninggalkan jejak apa pun yang bisa dibaca.
     */
    public function test_ajakan_daftar_pmb_menawarkan_dua_pilihan(): void
    {
        $html = $this->htmlSukses();
        $modal = $this->simpulLanjut($html);

        $this->assertStringContainsString('Tidak ingin menunggu', $modal->textContent);

        $wa = $this->xpath($html)->query(
            '//div[@data-lanjut-pmb]//a[contains(@href, "wa.me/'.config('kontak.cs.wa').'")]'
        );

        $this->assertSame(1, $wa->length, 'Pilihan WhatsApp harus menuju nomor CS dari config');
        $this->assertSame('_blank', $wa->item(0)->getAttribute('target'));
    }

    /**
     * Tiap pilihan mengirim peristiwa bernama sendiri ke Google Analytics.
     *
     * Outbound click bawaan GA4 hanya mencatat domain tujuan, sehingga seluruh
     * tombol PMB di situs - 20 buah, tersebar dari beranda sampai footer -
     * menumpuk jadi satu angka, begitu pula seluruh tautan WhatsApp. Nama
     * tersendiri inilah yang memisahkan kedua tombol di modal ini, dan hanya
     * dari situ dua pertanyaan bisa dijawab: berapa pengisi formulir yang
     * benar-benar lanjut mendaftar, dan berapa yang memilih chat lebih dulu.
     */
    public function test_tiap_pilihan_menamai_peristiwanya_sendiri(): void
    {
        $html = $this->htmlSukses();
        $tombol = $this->xpath($html)->query('//div[@data-lanjut-pmb]//a[@data-aksi]');

        $this->assertSame(2, $tombol->length, 'Kedua pilihan harus menamai aksinya sendiri');

        $aksi = [];

        foreach ($tombol as $satu) {
            $nama = $satu->getAttribute('data-aksi');

            // Syarat nama peristiwa GA4: diawali huruf, hanya huruf kecil,
            // angka, dan garis bawah, maksimal 40 aksara.
            $this->assertMatchesRegularExpression(
                '/^[a-z][a-z0-9_]{0,39}$/',
                $nama,
                "Nama peristiwa '{$nama}' tidak diterima Google Analytics"
            );

            // Berbeda dari peristiwa WhatsApp umum di footer, kalau tidak
            // keduanya menumpuk jadi satu angka lagi.
            $this->assertNotSame('manual_event_CONTACT', $nama);

            $aksi[] = $nama;
        }

        $this->assertSame($aksi, array_unique($aksi), 'Kedua pilihan tidak boleh bernama sama');

        // Namanya dibaca dari atribut, tidak ditulis ulang di JavaScript.
        $this->assertStringContainsString("gtag('event', tombol.dataset.aksi", $html);
    }

    public function test_ajakan_daftar_pmb_menyebut_kedua_kode(): void
    {
        $teks = $this->teksSukses();

        $this->assertStringContainsString(\App\Support\Referral::kode(), $teks);
        $this->assertStringContainsString('unsia.tubel', $teks);
    }

    /**
     * unsia.tubel punya DUA syarat, bukan satu.
     *
     * Menyebut keaparaturan saja membuat ASN jalur Reguler terbaca berhak
     * memakainya - padahal kode itu hanya berlaku di jalur Alih Jenjang dan
     * Transfer, dan kode yang tidak terpakai baru ketahuan setelah UKT dibayar,
     * saat tidak ada lagi yang bisa diperbaiki.
     *
     * Teksnya kini ringkas dan tidak lagi menyebut "bukan jalur Reguler"
     * terang-terangan, jadi yang dijaga adalah dua hal yang tersisa: jalurnya
     * tetap disebut, dan kode ini tidak boleh ikut berlabel "semua jalur" -
     * label yang memang menempel pada kode umum tepat di atasnya.
     *
     * YANG DICARI "Alih Jenjang", BUKAN "Alih Jenjang dan Transfer". Nama
     * jalurnya kini dibaca dari config/referral.php dan berbunyi "PMB Jalur
     * Alih Jenjang (Khusus ASN/TNI/Polri)". Mengunci kata "dan Transfer" di
     * sini berarti setiap penulisan ulang keterangan jalur harus menyunting
     * tes ini juga - padahal yang dijaganya bukan susunan katanya, melainkan
     * ada tidaknya batasan jalur sama sekali.
     */
    public function test_ajakan_daftar_pmb_membatasi_kode_tubel_ke_jalurnya(): void
    {
        $teks = $this->teksSukses();

        $this->assertMatchesRegularExpression(
            '/unsia\.tubel.{0,120}Alih Jenjang/s',
            $teks,
            'Kode unsia.tubel harus langsung disertai batasan jalurnya'
        );

        $this->assertDoesNotMatchRegularExpression(
            '/unsia\.tubel[^.]{0,40}semua jalur/i',
            $teks,
            'Kode unsia.tubel tidak berlaku di semua jalur'
        );
    }

    /**
     * Nominalnya dihitung dari config, tidak ditulis keras.
     *
     * Nilai config sengaja diganti ke angka yang tidak mungkin kebetulan sama,
     * lalu angka aslinya dipastikan HILANG dari halaman. Tanpa pemeriksaan
     * terakhir itu, nominal yang ditulis keras tetap lolos - angka baru cukup
     * muncul di tempat lain pada halaman yang sama.
     */
    public function test_ajakan_daftar_pmb_memakai_nominal_dari_config(): void
    {
        config(['referral.potongan' => 400_000, 'referral.cashback' => 50_000]);

        $teks = $this->teksSukses();

        // Totalnya dihitung dari kedua nilai di atas, bukan ditulis sendiri.
        $this->assertStringContainsString('Rp450.000', $teks);
        $this->assertStringNotContainsString('Rp600.000', $teks);
    }

    /**
     * Totalnya tidak boleh disebut sebagai potongan UKT semata.
     *
     * Potongan dibayar UNSIA, cashback dibayar UNSIA Story - dua pihak berbeda,
     * sebagaimana dinyatakan config/referral.php. Kalimat "potongan UKT 600
     * ribu" membuat pendaftar menagih seluruh jumlah itu di loket kampus,
     * padahal yang dipotong kampus hanya sebagiannya.
     *
     * Yang dilarang karena itu bukan penyebutan totalnya, melainkan penyebutan
     * total TANPA menamai cashback di kalimat yang sama. Pola bertahan ini
     * berhenti begitu kata "cashback" muncul di antara keduanya, sehingga
     * "potongan UKT + cashback total Rp600.000" lolos sementara "potongan UKT
     * Rp600.000" tertangkap.
     */
    public function test_ajakan_daftar_pmb_tidak_menyebut_total_sebagai_potongan_ukt(): void
    {
        $total = \App\Support\Referral::rupiah(\App\Support\Referral::totalManfaat());

        $this->assertDoesNotMatchRegularExpression(
            '/potongan UKT(?:(?!cashback)[^.])*'.preg_quote($total, '/').'/i',
            $this->teksSukses(),
            'Total tidak boleh disebut sebagai potongan UKT tanpa menamai cashback'
        );
    }

    /**
     * Besaran bantuan tidak disebut di mana pun, sesuai aturan di
     * config/bantuan.php: nilainya baru diumumkan saat periodenya dibuka.
     *
     * Diperiksa pada bagian setelah nama programnya, bukan seluruh halaman -
     * nominal potongan dan cashback memang ada di blok yang sama dan itu sah.
     */
    public function test_ajakan_daftar_pmb_tidak_menyebut_nominal_bantuan(): void
    {
        $this->assertDoesNotMatchRegularExpression(
            '/'.preg_quote(config('bantuan.nama'), '/').'.{0,170}(Rp\s?\d|\d+\s?(ribu|juta))/s',
            $this->teksSukses(),
            'Besaran Bantuan Pendidikan tidak boleh disebut'
        );
    }

    /**
     * Tautannya diambil dari config dan membuka tab baru.
     *
     * Tab baru bukan sekadar selera: halaman ini tetap hidup, sehingga catatan
     * klik keluar yang dikirim Google Analytics sempat terkirim sebelum
     * halamannya ditinggalkan. Kalau tombolnya membuka di tab yang sama,
     * sebagian kliknya tidak pernah tercatat.
     */
    public function test_ajakan_daftar_pmb_menautkan_portal_dari_config(): void
    {
        config(['pendaftaran.portal' => 'https://portal-uji.contoh.id']);

        $html = $this->htmlSukses();
        $tautan = $this->xpath($html)->query(
            '//div[@data-lanjut-pmb]//a[@href="https://portal-uji.contoh.id"]'
        );

        $this->assertSame(1, $tautan->length, 'Harus ada tepat satu tombol portal di modal');
        $this->assertSame(
            '_blank',
            $tautan->item(0)->getAttribute('target'),
            'Tombol portal harus membuka tab baru supaya kliknya tercatat'
        );

        // Alamatnya ikut terbaca orang, bukan hanya tersembunyi di href -
        // judul pilihannya menyebut domain yang sama dari config.
        $this->assertStringContainsString(
            'portal-uji.contoh.id',
            $this->simpulLanjut($html)->textContent
        );
    }

    /**
     * Peramban tanpa JavaScript tidak pernah membuka modalnya, jadi isi
     * terpentingnya diulang sebaris di dalam <noscript>.
     *
     * Tanpa itu, orang yang JavaScript-nya mati mengisi formulir lalu tidak
     * pernah diberi tahu bahwa ada kode referral yang harus diisi - dan
     * kehilangan itu baru ketahuan setelah UKT-nya dibayar.
     */
    public function test_ada_cadangan_tanpa_javascript(): void
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$this->htmlSukses());
        libxml_clear_errors();

        $noscript = $dom->getElementsByTagName('noscript');
        $teks = '';

        foreach ($noscript as $satu) {
            $teks .= $satu->textContent;
        }

        $this->assertStringContainsString(\App\Support\Referral::kode(), $teks);

        // Dibaca dari config, bukan ditulis ulang di sini. Kalimat ini pernah
        // ditulis sendiri-sendiri di delapan tempat dan kedelapannya menyebut
        // "sebelum membayar UKT" — benar, tetapi menyesatkan: kolomnya hanya
        // muncul saat biodata dilengkapi, jauh sebelum tagihan UKT terbit.
        $this->assertStringContainsString(\App\Support\Referral::waktuIsi(), $teks);
    }
}

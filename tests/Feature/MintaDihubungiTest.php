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
        $this->followingRedirects()
            ->post(route('minta-dihubungi.store'), $this->data(['nama' => '']))
            ->assertStatus(200)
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
}

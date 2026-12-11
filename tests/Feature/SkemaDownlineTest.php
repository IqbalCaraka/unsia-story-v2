<?php

namespace Tests\Feature;

use App\Models\Downline;
use App\Models\SkemaDownline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Skema downline: jenis kemitraan dan besar pendapatan per mahasiswa.
 *
 * Nominal di sini adalah uang yang dijanjikan ke mitra, jadi yang dijaga bukan
 * hanya "tersimpan atau tidak", melainkan juga siapa yang boleh menyentuhnya
 * dan apa yang terjadi pada skema yang sudah terlanjur dipakai.
 */
class SkemaDownlineTest extends TestCase
{
    use RefreshDatabase;

    private function superadmin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'email' => 'super@unsia.my.id']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'admin@unsia.my.id']);
    }

    private function data(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Reguler',
            'deskripsi' => 'Mitra perorangan.',
            'uang_pendapatan' => 50000,
            'aktif' => 1,
        ], $ganti);
    }

    // ---------- Wewenang ----------

    /**
     * Admin dipulangkan ke dashboard, bukan dibuntukan dengan 403 — mengikuti
     * perilaku SuperadminAuth yang sudah dipakai manajemen pengguna.
     */
    public function test_admin_biasa_tidak_boleh_membuka_skema(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.skema-downline.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_admin_biasa_tidak_boleh_membuat_skema(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.skema-downline.store'), $this->data())
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    public function test_superadmin_boleh_membuka(): void
    {
        $this->actingAs($this->superadmin())
            ->get(route('admin.skema-downline.index'))
            ->assertStatus(200);
    }

    // ---------- Menyimpan ----------

    public function test_skema_tersimpan(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data())
            ->assertRedirect(route('admin.skema-downline.index'))
            ->assertSessionHasNoErrors();

        $skema = SkemaDownline::firstOrFail();

        $this->assertSame('Reguler', $skema->nama);
        $this->assertSame(50000, $skema->uang_pendapatan);
        $this->assertTrue($skema->aktif);
    }

    public function test_nama_tidak_boleh_kembar(): void
    {
        SkemaDownline::create($this->data());

        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data())
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('skema_downlines', 1);
    }

    public function test_nominal_kelewat_besar_ditolak(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data(['uang_pendapatan' => 5000000000]))
            ->assertSessionHasErrors('uang_pendapatan');

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    /**
     * Checkbox yang tidak dicentang tidak ikut terkirim sama sekali. Kalau
     * ketiadaannya diartikan "biarkan seperti semula", skema tidak akan pernah
     * bisa dinonaktifkan lewat form.
     */
    public function test_tanpa_centang_aktif_skema_jadi_nonaktif(): void
    {
        $skema = SkemaDownline::create($this->data());

        $this->actingAs($this->superadmin())
            ->put(route('admin.skema-downline.update', $skema), [
                'nama' => 'Reguler',
                'uang_pendapatan' => 50000,
                // 'aktif' sengaja tidak dikirim
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse($skema->fresh()->aktif);
    }

    // ---------- Menghapus ----------

    public function test_skema_yang_belum_dipakai_boleh_dihapus(): void
    {
        $skema = SkemaDownline::create($this->data());

        $this->actingAs($this->superadmin())
            ->delete(route('admin.skema-downline.destroy', $skema))
            ->assertRedirect(route('admin.skema-downline.index'));

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    /**
     * Skema yang masih dipakai tidak boleh dihapus.
     *
     * Kalau dihapus, kolom skema di baris downline-nya ikut dikosongkan dan
     * tarif mereka diam-diam jatuh ke nol — tanpa ada yang memberi tahu.
     */
    public function test_skema_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $skema = SkemaDownline::create($this->data());
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        Downline::buatUntuk($user, 'aktif', $skema->id);

        $this->actingAs($this->superadmin())
            ->delete(route('admin.skema-downline.destroy', $skema))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('skema_downlines', 1);

        // Yang paling penting: tarif downline-nya tidak berubah diam-diam.
        $this->assertSame(50000, $user->fresh()->downline->tarif());
    }

    // ---------- Nominal berpemisah ribuan ----------

    /**
     * Kolomnya menampilkan "50.000" supaya nolnya mudah dihitung mata.
     * Titiknya harus dibuang DI SERVER, bukan hanya oleh JavaScript: kalau
     * JS-nya gagal termuat, isian itu tetap harus tersimpan benar.
     */
    public function test_nominal_bertitik_tetap_tersimpan_sebagai_angka(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data(['uang_pendapatan' => '1.250.000']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1250000, SkemaDownline::firstOrFail()->uang_pendapatan);
    }

    public function test_nominal_tanpa_titik_juga_tetap_diterima(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data(['uang_pendapatan' => '75000']))
            ->assertSessionHasNoErrors();

        $this->assertSame(75000, SkemaDownline::firstOrFail()->uang_pendapatan);
    }

    /**
     * Kolom kosong harus dilaporkan sebagai "wajib diisi", BUKAN diam-diam
     * berubah jadi 0 — nol yang muncul karena kelalaian tidak bisa dibedakan
     * dari nol yang disengaja.
     */
    public function test_nominal_kosong_dilaporkan_wajib_bukan_jadi_nol(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data(['uang_pendapatan' => '']))
            ->assertSessionHasErrors('uang_pendapatan');

        $this->assertDatabaseCount('skema_downlines', 0);
    }

    public function test_nominal_ditampilkan_bertitik_di_kolom_formnya(): void
    {
        SkemaDownline::create($this->data(['uang_pendapatan' => 1250000]));

        $this->actingAs($this->superadmin())
            ->get(route('admin.skema-downline.index'))
            ->assertStatus(200)
            ->assertSee('value="1.250.000"', false);
    }

    // ---------- Deskripsi Markdown ----------

    /**
     * Deskripsi disimpan APA ADANYA sebagai Markdown, bukan sebagai HTML.
     * Satu teks sumber, satu penerjemah — supaya tampilannya sama di mana pun
     * deskripsi itu dipakai.
     */
    public function test_deskripsi_disimpan_apa_adanya(): void
    {
        $markdown = "**Mitra utama**\n\n- Komisi penuh\n- Prioritas calon";

        $this->actingAs($this->superadmin())
            ->post(route('admin.skema-downline.store'), $this->data(['deskripsi' => $markdown]))
            ->assertSessionHasNoErrors();

        $this->assertSame($markdown, SkemaDownline::firstOrFail()->deskripsi);
    }

    public function test_deskripsi_diterjemahkan_jadi_html(): void
    {
        $skema = SkemaDownline::create($this->data([
            'deskripsi' => "**Mitra utama**\n\n- Komisi penuh\n- Prioritas calon",
        ]));

        $html = $skema->deskripsiHtml();

        $this->assertStringContainsString('<strong>Mitra utama</strong>', $html);
        $this->assertStringContainsString('<li>Komisi penuh</li>', $html);
        $this->assertStringContainsString('<ul>', $html);
    }

    public function test_miring_dan_daftar_bernomor_ikut_diterjemahkan(): void
    {
        $skema = SkemaDownline::create($this->data([
            'deskripsi' => "*catatan*\n\n1. langkah satu\n2. langkah dua",
        ]));

        $html = $skema->deskripsiHtml();

        $this->assertStringContainsString('<em>catatan</em>', $html);
        $this->assertStringContainsString('<ol>', $html);
        $this->assertStringContainsString('<li>langkah satu</li>', $html);
    }

    public function test_deskripsi_kosong_menghasilkan_html_kosong(): void
    {
        $skema = SkemaDownline::create($this->data(['deskripsi' => null]));

        $this->assertSame('', $skema->deskripsiHtml());
    }

    /**
     * Tag HTML yang terlanjur diketik harus TAMPIL sebagai teks, bukan
     * dijalankan. Halaman menampilkannya dengan {!! !!}, jadi inilah yang
     * menahan <script> agar tidak ikut terpasang di halaman mana pun.
     */
    public function test_html_mentah_di_deskripsi_tidak_dijalankan(): void
    {
        // Dipisah jadi dua paragraf dengan sengaja. CommonMark memperlakukan
        // baris yang diawali tag sebagai satu blok HTML utuh, sehingga Markdown
        // di baris yang SAMA memang tidak diproses — itu perilaku yang benar,
        // bukan kegagalan. Yang perlu dibuktikan: tagnya lumpuh, dan Markdown
        // di luar blok itu tetap hidup.
        $skema = SkemaDownline::create($this->data([
            'deskripsi' => "<script>alert(1)</script>\n\n**tetap tebal**",
        ]));

        $html = $skema->deskripsiHtml();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<strong>tetap tebal</strong>', $html);
    }

    public function test_html_sebaris_dengan_teks_ikut_dilumpuhkan(): void
    {
        $skema = SkemaDownline::create($this->data([
            'deskripsi' => 'Halo <img src=x onerror=alert(1)> dunia',
        ]));

        $html = $skema->deskripsiHtml();

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img', $html);
    }

    public function test_halaman_menampilkan_deskripsi_yang_sudah_jadi_html(): void
    {
        SkemaDownline::create($this->data(['deskripsi' => '**Mitra utama**']));

        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.skema-downline.index'))
            ->assertStatus(200)
            ->getContent();

        // Diperiksa DI DALAM sel deskripsinya, bukan di seluruh halaman.
        // Tanda bintangnya memang masih ada di halaman ini — di textarea modal
        // edit, dan di situ memang seharusnya mentah. Yang harus sudah jadi
        // HTML hanyalah yang ditampilkan di tabel.
        $this->assertMatchesRegularExpression(
            '/isi-markdown[^>]*>\s*<p><strong>Mitra utama<\/strong><\/p>/',
            $html,
            'Deskripsi di tabel belum diterjemahkan jadi HTML'
        );
    }

    /** Textarea pada modal edit harus memuat Markdown mentahnya, bukan HTML. */
    public function test_form_edit_memuat_markdown_mentahnya(): void
    {
        SkemaDownline::create($this->data(['deskripsi' => '**Mitra utama**']));

        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.skema-downline.index'))
            ->assertStatus(200)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<textarea[^>]*name="deskripsi"[^>]*>\*\*Mitra utama\*\*<\/textarea>/',
            $html,
            'Modal edit tidak memuat teks aslinya, jadi menyimpan ulang akan merusak isinya'
        );
    }

    // ---------- Tarif ----------

    public function test_downline_tanpa_skema_bertarif_nol(): void
    {
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        $dl = Downline::buatUntuk($user);

        $this->assertSame(0, $dl->tarif());
        $this->assertSame(0, $dl->potensiPendapatan());
    }

    public function test_mengubah_nominal_skema_mengubah_tarif_downlinenya(): void
    {
        $skema = SkemaDownline::create($this->data());
        $user = User::factory()->create(['role' => 'downline', 'email' => 'mitra@contoh.id']);
        $dl = Downline::buatUntuk($user, 'aktif', $skema->id);

        $this->assertSame(50000, $dl->tarif());

        $this->actingAs($this->superadmin())
            ->put(route('admin.skema-downline.update', $skema), [
                'nama' => 'Reguler',
                'uang_pendapatan' => 75000,
                'aktif' => 1,
            ])
            ->assertSessionHasNoErrors();

        $dl->refresh();
        $dl->unsetRelation('skema');

        $this->assertSame(75000, $dl->tarif());
    }
}

<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengelolaan artikel di panel admin.
 *
 * Ditulis setelah halaman edit dilaporkan gagal dibuka. Yang rusak ternyata
 * dua hal sekaligus, dan yang kedua tidak terlihat dari layar:
 *
 * 1. Tampilan edit memakai variabel $post, sementara controller mengirim
 *    $blogPost. Halamannya langsung gagal.
 *
 * 2. Rute resource memakai penanda {blog}, sedangkan method controller
 *    menerima $blogPost. Nama yang tidak cocok membuat pengikatan model
 *    tidak pernah terjadi, sehingga edit, update, dan destroy semuanya
 *    bekerja pada baris KOSONG, bukan baris yang diminta. Hapus pun
 *    tidak menghapus apa-apa, tanpa pesan galat apa pun.
 */
class BlogAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'admin@unsia.my.id']);
    }

    private function artikel(array $ganti = []): BlogPost
    {
        return BlogPost::create(array_merge([
            'judul' => 'Judul Lama',
            'slug' => 'judul-lama',
            'konten' => '<p>Isi lama.</p>',
            'kategori' => 'berita',
            'status' => 'published',
        ], $ganti));
    }

    private function dataValid(array $ganti = []): array
    {
        return array_merge([
            'judul' => 'Judul Baru',
            'konten' => '<p>Isi baru.</p>',
            'kategori' => 'berita',
            'status' => 'published',
        ], $ganti);
    }

    // ---------- Halaman edit ----------

    public function test_halaman_edit_bisa_dibuka(): void
    {
        $artikel = $this->artikel();

        $this->actingAs($this->admin())
            ->get(route('admin.blog.edit', $artikel))
            ->assertStatus(200);
    }

    public function test_halaman_edit_memuat_isi_artikel_yang_dibuka(): void
    {
        $artikel = $this->artikel([
            'judul' => 'Pendaftaran Gelombang 3 Dibuka',
            'slug' => 'pendaftaran-gelombang-3-dibuka',
            'konten' => '<p>Isi yang harus muncul di kotak editor.</p>',
        ]);

        $html = $this->actingAs($this->admin())
            ->get(route('admin.blog.edit', $artikel))
            ->assertStatus(200)
            ->getContent();

        // Judulnya harus sudah terisi di kolomnya, bukan kosong.
        $this->assertStringContainsString('value="Pendaftaran Gelombang 3 Dibuka"', $html);

        // Dan isinya ada di dalam textarea. Kalau formnya terbuka tapi kosong,
        // menyimpan akan menimpa artikel dengan tulisan kosong.
        $this->assertMatchesRegularExpression(
            '/<textarea[^>]*name="konten"[^>]*>.*Isi yang harus muncul di kotak editor\..*<\/textarea>/s',
            $html
        );
    }

    public function test_halaman_edit_menuju_artikel_yang_benar_saat_ada_beberapa(): void
    {
        $this->artikel(['judul' => 'Artikel Pertama', 'slug' => 'artikel-pertama']);
        $kedua = $this->artikel(['judul' => 'Artikel Kedua', 'slug' => 'artikel-kedua']);

        $this->actingAs($this->admin())
            ->get(route('admin.blog.edit', $kedua))
            ->assertStatus(200)
            ->assertSee('Artikel Kedua')
            ->assertDontSee('Artikel Pertama');
    }

    // ---------- Menyimpan perubahan ----------

    public function test_perubahan_tersimpan_ke_artikel_yang_dibuka(): void
    {
        $artikel = $this->artikel();

        $this->actingAs($this->admin())
            ->put(route('admin.blog.update', $artikel), $this->dataValid())
            ->assertRedirect(route('admin.blog.index'))
            ->assertSessionHasNoErrors();

        $artikel->refresh();

        $this->assertSame('Judul Baru', $artikel->judul);
        $this->assertSame('<p>Isi baru.</p>', $artikel->konten);
    }

    /**
     * Pengikatan model yang gagal tidak melempar galat; ia memberi baris
     * kosong. Akibatnya update bisa membuat baris BARU alih-alih mengubah
     * yang lama. Jumlah barisnya yang membuktikan.
     */
    public function test_menyimpan_tidak_membuat_artikel_baru(): void
    {
        $artikel = $this->artikel();

        $this->actingAs($this->admin())
            ->put(route('admin.blog.update', $artikel), $this->dataValid());

        $this->assertDatabaseCount('blog_posts', 1);
    }

    public function test_artikel_lain_tidak_ikut_berubah(): void
    {
        $pertama = $this->artikel(['judul' => 'Artikel Pertama', 'slug' => 'artikel-pertama']);
        $kedua = $this->artikel(['judul' => 'Artikel Kedua', 'slug' => 'artikel-kedua']);

        $this->actingAs($this->admin())
            ->put(route('admin.blog.update', $kedua), $this->dataValid());

        $this->assertSame('Artikel Pertama', $pertama->fresh()->judul);
        $this->assertSame('Judul Baru', $kedua->fresh()->judul);
    }

    // ---------- Menghapus ----------

    /**
     * Tanpa pengikatan model, delete() dipanggil pada baris kosong dan
     * Eloquent diam-diam tidak melakukan apa-apa. Panelnya tetap
     * menampilkan "berhasil dihapus", sementara artikelnya masih ada.
     */
    public function test_artikel_benar_benar_terhapus(): void
    {
        $artikel = $this->artikel();

        $this->actingAs($this->admin())
            ->delete(route('admin.blog.destroy', $artikel))
            ->assertRedirect(route('admin.blog.index'));

        $this->assertDatabaseCount('blog_posts', 0);
    }

    public function test_menghapus_satu_tidak_menghapus_yang_lain(): void
    {
        $pertama = $this->artikel(['judul' => 'Artikel Pertama', 'slug' => 'artikel-pertama']);
        $kedua = $this->artikel(['judul' => 'Artikel Kedua', 'slug' => 'artikel-kedua']);

        $this->actingAs($this->admin())
            ->delete(route('admin.blog.destroy', $kedua));

        $this->assertDatabaseCount('blog_posts', 1);
        $this->assertNotNull($pertama->fresh());
    }

    // ---------- Wewenang ----------

    public function test_tamu_tidak_bisa_membuka_halaman_edit(): void
    {
        $artikel = $this->artikel();

        $this->get(route('admin.blog.edit', $artikel))->assertRedirect('/admin/login');
    }

    public function test_mahasiswa_tidak_bisa_membuka_halaman_edit(): void
    {
        $artikel = $this->artikel();
        $mhs = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($mhs)
            ->get(route('admin.blog.edit', $artikel))
            ->assertRedirect(route('profil.edit'));
    }
}

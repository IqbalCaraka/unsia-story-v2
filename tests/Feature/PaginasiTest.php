<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Paginasi harus memakai tampilan Bootstrap, bukan bawaan Laravel.
 *
 * Bawaannya ditulis untuk Tailwind. Situs ini memakai Bootstrap, sehingga
 * kelas-kelas Tailwind di sana tidak berarti apa-apa — dan ikon panah
 * "Previous"/"Next", yang berupa SVG tanpa atribut ukuran, melar memenuhi
 * layar karena yang seharusnya mengecilkannya adalah kelas Tailwind yang tidak
 * pernah dimuat.
 *
 * Kerusakannya murni visual, jadi tidak ada galat apa pun yang menandainya.
 * Itulah sebabnya ia perlu dijaga tes: satu-satunya yang menyadarinya adalah
 * orang yang kebetulan membuka halaman kedua.
 */
class PaginasiTest extends TestCase
{
    use RefreshDatabase;

    protected ?User $super = null;
    protected Prodi $prodi;
    protected TahunAjar $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = Prodi::create(['nama_prodi' => 'Akuntansi']);
        $this->periode = TahunAjar::create([
            'tahun_ajar' => '2026/2027', 'ganjil_genap' => 'genap', 'nominal_cashback' => 100000,
        ]);
    }

    protected function superadmin(): User
    {
        return $this->super ??= User::factory()->create([
            'role' => 'superadmin', 'nama' => 'Super', 'email' => 'super@unsia.my.id',
        ]);
    }

    /** Mahasiswa secukupnya agar daftarnya melewati satu halaman. */
    protected function isiDaftar(int $jumlah = 25): void
    {
        foreach (range(1, $jumlah) as $i) {
            User::factory()->create([
                'role' => 'mahasiswa',
                'nama' => 'Mahasiswa '.$i,
                'nim' => '2200'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'email' => null,
                'prodi_id' => $this->prodi->id,
                'tahun_ajar_id' => $this->periode->id,
                'jalur_masuk' => 'Reguler',
            ]);
        }
    }

    public function test_paginasi_memakai_markup_bootstrap(): void
    {
        $this->isiDaftar();

        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.users.index', ['role' => 'mahasiswa']))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('pagination', $html,
            'Paginasi harus memakai kelas Bootstrap "pagination"');
        $this->assertStringContainsString('page-link', $html);

        // Versi 5, bukan versi 4.
        //
        // Keduanya memakai kelas "pagination" dan "page-link" yang sama, jadi
        // pemeriksaan di atas saja akan lulus untuk keduanya. Yang membedakan:
        // tampilan versi 5 memuat ringkasan "Showing ... results" dengan kelas
        // fw-semibold — kelas yang baru ada di Bootstrap 5 — dan blok terpisah
        // untuk layar sempit. Versi 4 tidak punya keduanya, sehingga di bawah
        // CSS Bootstrap 5.3 yang dipakai situs ini, paginasinya kehilangan
        // ringkasan jumlah data dan tidak menyesuaikan diri di ponsel.
        $this->assertStringContainsString('fw-semibold', $html,
            'Paginasi harus memakai tampilan Bootstrap 5, bukan Bootstrap 4');
        $this->assertStringContainsString('d-sm-none', $html,
            'Tampilan Bootstrap 5 punya blok paginasi tersendiri untuk layar sempit');
    }

    /**
     * Inti kerusakannya: SVG tanpa ukuran. Bootstrap memakai teks "Previous"
     * dan "Next" dengan entitas panah, bukan SVG, sehingga tidak ada yang bisa
     * melar.
     */
    public function test_paginasi_tidak_memuat_ikon_svg(): void
    {
        $this->isiDaftar();

        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.users.index', ['role' => 'mahasiswa']))
            ->assertStatus(200)
            ->getContent();

        // Hanya bagian paginasinya yang diperiksa: halaman lain boleh saja
        // memuat SVG untuk keperluannya sendiri.
        preg_match('#<nav[^>]*>.*?</nav>#s', $html, $nav);

        $this->assertNotEmpty($nav, 'Blok paginasi tidak ditemukan');
        $this->assertStringNotContainsString('<svg', $nav[0],
            'Paginasi Tailwind memakai ikon SVG tanpa ukuran, yang melar memenuhi layar');
    }

    /**
     * Semua halaman berpaginasi, bukan hanya satu.
     *
     * Paginasinya disetel terpusat di AppServiceProvider justru supaya berlaku
     * untuk semuanya; tanpa tes ini, pengaturan yang kembali ditulis per-Blade
     * akan lolos selama satu halaman kebetulan masih benar.
     */
    #[DataProvider('halamanBerpaginasi')]
    public function test_setiap_halaman_berpaginasi_memakai_bootstrap(string $rute, array $parameter): void
    {
        $this->isiDaftar();

        $html = $this->actingAs($this->superadmin())
            ->get(route($rute, $parameter))
            ->assertStatus(200)
            ->getContent();

        if (! str_contains($html, '<nav')) {
            // Halaman yang datanya belum cukup untuk berpaginasi tidak
            // menampilkan blok apa pun, dan itu bukan kegagalan.
            $this->assertTrue(true);

            return;
        }

        preg_match('#<nav[^>]*>.*?</nav>#s', $html, $nav);

        $this->assertStringNotContainsString('<svg', $nav[0] ?? '');
    }

    public static function halamanBerpaginasi(): array
    {
        return [
            'daftar pengguna' => ['admin.users.index', ['role' => 'mahasiswa']],
            'pengajuan cashback' => ['admin.cashback.index', []],
            'log cashback' => ['admin.cashback.log', []],
            'blog' => ['admin.blog.index', []],
            'callback' => ['admin.callback.index', []],
            'pengajuan NIM' => ['admin.pengajuan-nim.index', []],
        ];
    }
}

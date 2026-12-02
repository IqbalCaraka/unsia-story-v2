<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jalur masuk mahasiswa, lewat form admin.
 *
 * Jalur impor massal diuji terpisah di ImporPesertaTest; yang dijaga di sini
 * adalah jalur satuan — menambah atau mengubah satu mahasiswa dari panel.
 */
class JalurMasukTest extends TestCase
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

    protected function dataMahasiswa(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'role' => 'mahasiswa',
            'nim' => '2201234567',
            'email' => null,
            'prodi_id' => $this->prodi->id,
            'tahun_ajar_id' => $this->periode->id,
            'gelombang' => 3,
            'jalur_masuk' => 'Reguler',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $ganti);
    }

    /** Ketiganya harus bisa dipilih, bukan hanya yang pertama. */
    public function test_setiap_jalur_di_config_bisa_disimpan(): void
    {
        foreach (config('pendaftaran.jalur_masuk') as $i => $jalur) {
            $this->actingAs($this->superadmin())
                ->post(route('admin.users.store'), $this->dataMahasiswa([
                    'nim' => '220000000'.$i,
                    'jalur_masuk' => $jalur,
                ]))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('users', [
                'nim' => '220000000'.$i,
                'jalur_masuk' => $jalur,
            ]);
        }
    }

    public function test_jalur_masuk_wajib_untuk_mahasiswa(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa(['jalur_masuk' => null]))
            ->assertSessionHasErrors('jalur_masuk');

        $this->assertDatabaseMissing('users', ['nim' => '2201234567']);
    }

    /**
     * Daftarnya tertutup: jalur ditetapkan kampus, jadi nilai di luar daftar
     * bukan data yang sah melainkan salah ketik — atau kiriman yang dipalsukan,
     * sebab dropdown di form tidak pernah menawarkannya.
     */
    public function test_jalur_di_luar_daftar_ditolak(): void
    {
        foreach (['Jalur Mandiri', 'reguler saja', ''] as $bukan) {
            $this->actingAs($this->superadmin())
                ->post(route('admin.users.store'), $this->dataMahasiswa(['jalur_masuk' => $bukan]))
                ->assertSessionHasErrors('jalur_masuk');
        }

        $this->assertDatabaseMissing('users', ['nim' => '2201234567']);
    }

    /**
     * Role selain mahasiswa tidak punya jalur masuk. Dikosongkan, bukan
     * dibiarkan: sisa nilai dari saat akun itu masih mahasiswa akan terbaca
     * seolah seorang admin mendaftar lewat jalur Beasiswa.
     */
    public function test_jalur_dikosongkan_untuk_role_selain_mahasiswa(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa([
                'role' => 'admin',
                'nim' => null,
                'email' => 'admin2@unsia.my.id',
                'jalur_masuk' => 'Beasiswa',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'admin2@unsia.my.id',
            'jalur_masuk' => null,
        ]);
    }

    public function test_jalur_bisa_diubah_lewat_form_edit(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa());

        $user = User::where('nim', '2201234567')->firstOrFail();

        $this->actingAs($this->superadmin())
            ->put(route('admin.users.update', $user->id), $this->dataMahasiswa([
                'jalur_masuk' => 'Beasiswa',
                'password' => null,
                'password_confirmation' => null,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Beasiswa', $user->fresh()->jalur_masuk);
    }

    /**
     * Pilihan di form harus sama dengan yang diterima server. Daftar kembar
     * pasti berbeda suatu saat, dan akibatnya admin memilih jalur yang justru
     * ditolak servernya sendiri.
     */
    public function test_pilihan_di_form_diambil_dari_config(): void
    {
        $html = $this->actingAs($this->superadmin())
            ->get(route('admin.users.create'))
            ->assertStatus(200)
            ->getContent();

        preg_match('#<select[^>]*id="jalur_masuk".*?</select>#s', $html, $pilihan);

        $this->assertNotEmpty($pilihan, 'Dropdown jalur masuk tidak ditemukan');

        preg_match_all('#<option value="([^"]*)"#', $pilihan[0], $cocok);

        $this->assertSame(
            array_merge([''], config('pendaftaran.jalur_masuk')),
            array_map('html_entity_decode', $cocok[1]),
            'Pilihan jalur masuk harus sama dengan config, diawali pilihan kosong'
        );
    }

    /**
     * Mahasiswa perlu bisa membaca jalur masuknya sendiri.
     *
     * Jalur inilah yang menentukan haknya atas cashback, jadi kalau hanya admin
     * yang bisa melihatnya, hilangnya menu Cashback tidak punya penjelasan apa
     * pun dari sisi mahasiswa.
     */
    public function test_jalur_tampil_di_profil_mahasiswa_sendiri(): void
    {
        foreach (config('pendaftaran.jalur_masuk') as $i => $jalur) {
            $mahasiswa = User::factory()->create([
                'role' => 'mahasiswa',
                'nama' => 'Budi Santoso',
                'nim' => '221000000'.$i,
                'email' => null,
                'prodi_id' => $this->prodi->id,
                'tahun_ajar_id' => $this->periode->id,
                'jalur_masuk' => $jalur,
            ]);

            $this->actingAs($mahasiswa)
                ->get(route('profil.edit'))
                ->assertStatus(200)
                ->assertSee('Jalur Masuk')
                ->assertSee($jalur);
        }
    }

    /**
     * Data mahasiswa lama jalur masuknya kosong, sebab kolomnya baru ada.
     * Halaman profil tetap harus terbuka dan tandanya terbaca sebagai belum
     * tercatat, bukan sebagai galat.
     */
    public function test_profil_tetap_terbuka_saat_jalur_masuk_kosong(): void
    {
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'nama' => 'Budi Santoso',
            'nim' => '2299999999',
            'email' => null,
            'prodi_id' => $this->prodi->id,
            'tahun_ajar_id' => $this->periode->id,
            'jalur_masuk' => null,
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('profil.edit'))
            ->assertStatus(200)
            ->assertSee('Jalur Masuk')
            ->assertSee('belum pernah tercatat');
    }

    /** Jalurnya terbaca di daftar pengguna, bukan hanya tersimpan diam-diam. */
    public function test_jalur_tampil_di_daftar_pengguna(): void
    {
        $this->actingAs($this->superadmin())
            ->post(route('admin.users.store'), $this->dataMahasiswa(['jalur_masuk' => 'Beasiswa']));

        $this->actingAs($this->superadmin())
            ->get(route('admin.users.index', ['role' => 'mahasiswa']))
            ->assertStatus(200)
            ->assertSee('Beasiswa');
    }
}

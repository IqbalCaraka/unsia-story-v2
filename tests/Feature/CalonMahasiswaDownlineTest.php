<?php

namespace Tests\Feature;

use App\Models\CalonMahasiswa;
use App\Models\Downline;
use App\Models\Prodi;
use App\Models\SkemaDownline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pendataan calon mahasiswa oleh downline.
 *
 * Dua hal yang paling perlu dijaga di sini:
 *
 * 1. Pemisahan antar-downline. Satu mitra tidak boleh melihat, mengubah, atau
 *    menghapus calon milik mitra lain — datanya berisi nama dan nomor orang
 *    yang tidak tahu datanya dipegang siapa saja.
 * 2. Hitungan uangnya. Potensi dari seluruh calon, terkonfirmasi hanya dari
 *    yang berstatus "mendaftar". Kalau keduanya tertukar, angka yang dijanjikan
 *    ke mitra jadi salah.
 */
class CalonMahasiswaDownlineTest extends TestCase
{
    use RefreshDatabase;

    private function skema(int $tarif = 50000, string $nama = 'Reguler'): SkemaDownline
    {
        return SkemaDownline::create([
            'nama' => $nama,
            'uang_pendapatan' => $tarif,
            'aktif' => true,
        ]);
    }

    /** @return array{0: User, 1: Downline} */
    private function downline(
        string $email = 'mitra@contoh.id',
        string $status = 'aktif',
        ?SkemaDownline $skema = null,
    ): array {
        $user = User::factory()->create(['role' => 'downline', 'email' => $email]);
        $dl = Downline::buatUntuk($user, $status, $skema?->id);

        return [$user, $dl];
    }

    private function data(array $ganti = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'no_hp' => '0812 3456 7890',
        ], $ganti);
    }

    // ---------- Siapa yang boleh masuk ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('downline.calon.index'))->assertRedirect('/admin/login');
    }

    public function test_mahasiswa_tidak_boleh_masuk(): void
    {
        $mhs = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($mhs)
            ->get(route('downline.calon.index'))
            ->assertRedirect(route('profil.edit'));
    }

    public function test_superadmin_tidak_boleh_masuk_halaman_downline(): void
    {
        $super = User::factory()->create(['role' => 'superadmin', 'email' => 'super@unsia.my.id']);

        $this->actingAs($super)
            ->get(route('downline.calon.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    /**
     * Downline nonaktif ditolak, bukan dibiarkan melihat halaman kosong.
     * Kalau ia masih bisa mendata, angkanya terus bertambah padahal
     * kemitraannya sudah dihentikan.
     */
    public function test_downline_nonaktif_ditolak(): void
    {
        [$user] = $this->downline(status: 'tidak_aktif', skema: $this->skema());

        $this->actingAs($user)
            ->get(route('downline.calon.index'))
            ->assertRedirect(route('profil.edit'));
    }

    public function test_downline_nonaktif_tidak_bisa_menyimpan(): void
    {
        [$user] = $this->downline(status: 'tidak_aktif', skema: $this->skema());

        $this->actingAs($user)->post(route('downline.calon.store'), $this->data());

        $this->assertDatabaseCount('calon_mahasiswa', 0);
    }

    public function test_downline_aktif_boleh_masuk(): void
    {
        [$user] = $this->downline(skema: $this->skema());

        $this->actingAs($user)
            ->get(route('downline.calon.index'))
            ->assertStatus(200);
    }

    // ---------- Menyimpan ----------

    public function test_calon_tersimpan_dengan_kode_downline_penginputnya(): void
    {
        [$user, $dl] = $this->downline(skema: $this->skema());

        $this->actingAs($user)
            ->post(route('downline.calon.store'), $this->data())
            ->assertRedirect(route('downline.calon.index'))
            ->assertSessionHasNoErrors();

        $calon = CalonMahasiswa::firstOrFail();

        $this->assertSame('Budi Santoso', $calon->nama);
        $this->assertSame($dl->id, $calon->downline_id);
        $this->assertSame($dl->kode_downline, $calon->kode_downline);

        // Belum disentuh siapa pun, jadi statusnya yang paling awal.
        $this->assertSame('baru', $calon->status);
    }

    public function test_nama_dan_no_hp_wajib(): void
    {
        [$user] = $this->downline(skema: $this->skema());

        $this->actingAs($user)
            ->post(route('downline.calon.store'), ['nama' => '', 'no_hp' => ''])
            ->assertSessionHasErrors(['nama', 'no_hp']);

        $this->assertDatabaseCount('calon_mahasiswa', 0);
    }

    public function test_email_dan_prodi_boleh_kosong(): void
    {
        [$user] = $this->downline(skema: $this->skema());

        $this->actingAs($user)
            ->post(route('downline.calon.store'), $this->data())
            ->assertSessionHasNoErrors();

        $calon = CalonMahasiswa::firstOrFail();

        $this->assertNull($calon->email);
        $this->assertNull($calon->prodi_id);
    }

    public function test_email_dan_prodi_tersimpan_kalau_diisi(): void
    {
        [$user] = $this->downline(skema: $this->skema());
        $prodi = Prodi::create(['nama_prodi' => 'Akuntansi']);

        $this->actingAs($user)
            ->post(route('downline.calon.store'), $this->data([
                'email' => 'budi@contoh.id',
                'prodi_id' => $prodi->id,
            ]))
            ->assertSessionHasNoErrors();

        $calon = CalonMahasiswa::firstOrFail();

        $this->assertSame('budi@contoh.id', $calon->email);
        $this->assertSame($prodi->id, $calon->prodi_id);
    }

    public function test_nomor_yang_sama_tidak_boleh_didata_dua_kali_oleh_downline_yang_sama(): void
    {
        [$user] = $this->downline(skema: $this->skema());

        $this->actingAs($user)->post(route('downline.calon.store'), $this->data());

        $this->actingAs($user)
            ->post(route('downline.calon.store'), $this->data(['nama' => 'Nama Lain']))
            ->assertSessionHasErrors('no_hp');

        $this->assertDatabaseCount('calon_mahasiswa', 1);
    }

    /** Dua mitra boleh mendampingi orang yang sama; itu urusan manusia. */
    public function test_downline_berbeda_boleh_mendata_nomor_yang_sama(): void
    {
        $skema = $this->skema();
        [$satu] = $this->downline('satu@contoh.id', skema: $skema);
        [$dua] = $this->downline('dua@contoh.id', skema: $skema);

        $this->actingAs($satu)->post(route('downline.calon.store'), $this->data())
            ->assertSessionHasNoErrors();
        $this->actingAs($dua)->post(route('downline.calon.store'), $this->data())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('calon_mahasiswa', 2);
    }

    /**
     * Kode boleh diganti superadmin kelak. Calon yang sudah didata harus tetap
     * menyimpan kode LAMA — itulah kode yang benar-benar dibagikan kepadanya,
     * dan riwayat tidak boleh berubah surut hanya karena kodenya diperbarui.
     */
    public function test_calon_tetap_menyimpan_kode_lama_setelah_kodenya_diganti(): void
    {
        [$user, $dl] = $this->downline(skema: $this->skema());
        $kodeLama = $dl->kode_downline;

        $this->actingAs($user)
            ->post(route('downline.calon.store'), $this->data())
            ->assertSessionHasNoErrors();

        $dl->update(['kode_downline' => 'KODEBARU2027']);

        $calon = CalonMahasiswa::firstOrFail();

        $this->assertSame($kodeLama, $calon->kode_downline);
        $this->assertNotSame('KODEBARU2027', $calon->kode_downline);

        // Calon BERIKUTNYA memakai kode yang baru.
        $this->actingAs($user)
            ->post(route('downline.calon.store'), $this->data([
                'nama' => 'Calon Kedua', 'no_hp' => '089999999999',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'KODEBARU2027',
            CalonMahasiswa::where('nama', 'Calon Kedua')->firstOrFail()->kode_downline
        );
    }

    // ---------- Pemisahan antar-downline ----------

    public function test_downline_hanya_melihat_calonnya_sendiri(): void
    {
        $skema = $this->skema();
        [$satu, $dlSatu] = $this->downline('satu@contoh.id', skema: $skema);
        [$dua, $dlDua] = $this->downline('dua@contoh.id', skema: $skema);

        $dlSatu->calonMahasiswa()->create([
            'kode_downline' => $dlSatu->kode_downline,
            'nama' => 'Calon Milik Satu', 'no_hp' => '081111111111',
        ]);
        $dlDua->calonMahasiswa()->create([
            'kode_downline' => $dlDua->kode_downline,
            'nama' => 'Calon Milik Dua', 'no_hp' => '082222222222',
        ]);

        $this->actingAs($satu)
            ->get(route('downline.calon.index'))
            ->assertStatus(200)
            ->assertSee('Calon Milik Satu')
            ->assertDontSee('Calon Milik Dua');
    }

    public function test_downline_tidak_bisa_mengubah_calon_milik_orang_lain(): void
    {
        $skema = $this->skema();
        [$satu] = $this->downline('satu@contoh.id', skema: $skema);
        [, $dlDua] = $this->downline('dua@contoh.id', skema: $skema);

        $milikDua = $dlDua->calonMahasiswa()->create([
            'kode_downline' => $dlDua->kode_downline,
            'nama' => 'Calon Milik Dua', 'no_hp' => '082222222222',
        ]);

        $this->actingAs($satu)
            ->put(route('downline.calon.update', $milikDua), [
                'nama' => 'Dibajak', 'no_hp' => '082222222222',
            ])
            ->assertStatus(404);

        $this->assertSame('Calon Milik Dua', $milikDua->fresh()->nama);
    }

    public function test_downline_tidak_bisa_menghapus_calon_milik_orang_lain(): void
    {
        $skema = $this->skema();
        [$satu] = $this->downline('satu@contoh.id', skema: $skema);
        [, $dlDua] = $this->downline('dua@contoh.id', skema: $skema);

        $milikDua = $dlDua->calonMahasiswa()->create([
            'kode_downline' => $dlDua->kode_downline,
            'nama' => 'Calon Milik Dua', 'no_hp' => '082222222222',
        ]);

        $this->actingAs($satu)
            ->delete(route('downline.calon.destroy', $milikDua))
            ->assertStatus(404);

        $this->assertDatabaseCount('calon_mahasiswa', 1);
    }

    public function test_downline_bisa_mengubah_dan_menghapus_calonnya_sendiri(): void
    {
        [$user, $dl] = $this->downline(skema: $this->skema());

        $calon = $dl->calonMahasiswa()->create([
            'kode_downline' => $dl->kode_downline,
            'nama' => 'Budi', 'no_hp' => '081111111111',
        ]);

        $this->actingAs($user)
            ->put(route('downline.calon.update', $calon), [
                'nama' => 'Budi Santoso', 'no_hp' => '081111111111', 'status' => 'dihubungi',
            ])
            ->assertSessionHasNoErrors();

        $calon->refresh();
        $this->assertSame('Budi Santoso', $calon->nama);
        $this->assertSame('dihubungi', $calon->status);

        $this->actingAs($user)->delete(route('downline.calon.destroy', $calon));
        $this->assertDatabaseCount('calon_mahasiswa', 0);
    }

    // ---------- Hitungan uang ----------

    public function test_potensi_dihitung_dari_seluruh_calon(): void
    {
        [, $dl] = $this->downline(skema: $this->skema(50000));

        foreach (range(1, 4) as $i) {
            $dl->calonMahasiswa()->create([
                'kode_downline' => $dl->kode_downline,
                'nama' => "Calon $i", 'no_hp' => "08100000000$i",
            ]);
        }

        $this->assertSame(200000, $dl->potensiPendapatan());
    }

    /**
     * Yang terkonfirmasi HANYA berstatus "mendaftar".
     *
     * Kalau ini ikut menghitung status lain, angka potensi bisa dinaikkan
     * hanya dengan menambah nama, dan tidak ada cara membedakannya dari
     * pendapatan yang benar-benar sudah terjadi.
     */
    public function test_terkonfirmasi_hanya_dari_yang_berstatus_mendaftar(): void
    {
        [, $dl] = $this->downline(skema: $this->skema(50000));

        $status = ['baru', 'dihubungi', 'mendaftar', 'mendaftar', 'batal'];

        foreach ($status as $i => $s) {
            $dl->calonMahasiswa()->create([
                'kode_downline' => $dl->kode_downline,
                'nama' => "Calon $i", 'no_hp' => "08100000000$i", 'status' => $s,
            ]);
        }

        // 5 calon x Rp50.000 = Rp250.000 potensi
        $this->assertSame(250000, $dl->potensiPendapatan());

        // tapi hanya 2 yang mendaftar = Rp100.000
        $this->assertSame(100000, $dl->pendapatanTerkonfirmasi());
    }

    public function test_tarif_mengikuti_skema_masing_masing_downline(): void
    {
        [, $murah] = $this->downline('murah@contoh.id', skema: $this->skema(50000, 'Reguler'));
        [, $mahal] = $this->downline('mahal@contoh.id', skema: $this->skema(100000, 'Premium'));

        foreach ([$murah, $mahal] as $dl) {
            $dl->calonMahasiswa()->create([
                'kode_downline' => $dl->kode_downline,
                'nama' => 'Calon', 'no_hp' => '0811'.$dl->id.'1111',
            ]);
        }

        $this->assertSame(50000, $murah->potensiPendapatan());
        $this->assertSame(100000, $mahal->potensiPendapatan());
    }

    /**
     * Angka di halaman tidak boleh ikut berubah saat daftarnya disaring.
     *
     * Dulu mudah keliru: menghitung dari koleksi yang sedang ditampilkan
     * membuat potensi pendapatan menyusut hanya karena pengguna mencari nama.
     */
    public function test_potensi_tidak_berubah_saat_daftar_disaring(): void
    {
        [$user, $dl] = $this->downline(skema: $this->skema(50000));

        foreach (['Budi', 'Siti', 'Andi', 'Rina'] as $i => $nama) {
            $dl->calonMahasiswa()->create([
                'kode_downline' => $dl->kode_downline,
                'nama' => $nama, 'no_hp' => "08100000000$i",
            ]);
        }

        // Tanpa saringan maupun dengan saringan yang hanya menyisakan satu
        // baris, kartu potensinya harus tetap Rp200.000.
        foreach (['', 'Budi'] as $cari) {
            $html = $this->actingAs($user)
                ->get(route('downline.calon.index', $cari ? ['q' => $cari] : []))
                ->assertStatus(200)
                ->getContent();

            $this->assertStringContainsString('Rp 200.000', $html,
                "Potensi berubah saat disaring dengan '{$cari}'");
        }
    }

    /**
     * Halaman ini dipakai dari ponsel, dan tabelnya harus ikut aturan kartu
     * yang sama dengan panel admin — kalau tidak, kolom Aksi berada di luar
     * layar. AdminResponsifTest menjaga halaman admin; yang ini bukan halaman
     * admin, jadi dijaga di sini.
     */
    public function test_tabelnya_memakai_tata_letak_kartu(): void
    {
        [$user] = $this->downline(skema: $this->skema());

        $html = $this->actingAs($user)
            ->get(route('downline.calon.index'))
            ->assertStatus(200)
            ->getContent();

        preg_match_all('#<table[^>]*>#', $html, $tabel);

        $this->assertNotEmpty($tabel[0], 'Halaman calon downline tidak punya tabel');

        foreach ($tabel[0] as $tag) {
            $this->assertStringContainsString('tabel-kartu', $tag,
                "Tabel ini tidak memakai tata letak kartu: {$tag}");
        }
    }

    public function test_downline_tanpa_skema_diberi_tahu_bahwa_pendapatannya_nol(): void
    {
        [$user] = $this->downline();

        $this->actingAs($user)
            ->get(route('downline.calon.index'))
            ->assertStatus(200)
            ->assertSee('belum ditetapkan pada skema mana pun', false);
    }
}

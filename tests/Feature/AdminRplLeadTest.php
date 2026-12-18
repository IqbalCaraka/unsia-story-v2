<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\RplLeadController;
use App\Http\Controllers\KonversiController;
use App\Models\RplLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Panel prospek Konversi Mata Kuliah.
 *
 * Dua hal yang paling perlu dijaga:
 *
 * 1. Cakupan penyaring. Rentang dan pencarian menyaring SEMUANYA — ringkasan,
 *    grafik, dan daftar. Tab jenis hanya menyaring daftarnya, sebab kartu per
 *    jenis adalah perbandingan antar jenis; disaring, tab "Transfer S1" akan
 *    melaporkan "Alih Jenjang D3: 0" untuk data yang sebenarnya sehat.
 * 2. Ketahanan terhadap isi kolom input_mk. Kolom itu menyimpan JSON yang
 *    ditulis halaman publik, dan satu baris rusak tidak boleh menjatuhkan
 *    seluruh panel.
 */
class AdminRplLeadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    private function buka(array $kueri = [])
    {
        return $this->actingAs($this->admin())
            ->get(route('admin.rpl.index', $kueri))
            ->assertStatus(200);
    }

    /**
     * Penghitung agar tiap prospek uji punya nomor sendiri.
     *
     * Daftarnya satu baris per orang, jadi prospek yang nomornya sama akan
     * tergabung. Yang dianggap orang berbeda harus bernomor berbeda — dan
     * tesnya yang memang menguji penggabungan menyebut nomornya sendiri.
     */
    private int $urutan = 0;

    private function prospek(array $ganti = []): RplLead
    {
        $this->urutan++;

        return RplLead::create(array_merge([
            'nama' => 'Budi Santoso',
            'email' => 'budi'.$this->urutan.'@contoh.id',
            'whatsapp' => '0812'.str_pad((string) $this->urutan, 8, '0', STR_PAD_LEFT),
            'sumber' => 'RPL Konversi',
            'prodi_cocok' => 'Sistem Informasi',
            'jenis_rpl' => KonversiController::JENIS_LABEL['pindahan'],
            'input_mk' => json_encode([
                'selected' => ['Algoritma dan Pemrograman'],
                'freetext' => [
                    ['input' => 'Basis Data Lanjut', 'match' => 'Basis Data', 'score' => 80, 'status' => 'cocok'],
                ],
            ]),
        ], $ganti));
    }

    // ---------- Siapa yang boleh masuk ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.rpl.index'))->assertRedirect('/admin/login');
    }

    /** AdminAuth memulangkan yang bukan pengelola ke halaman profilnya sendiri. */
    public function test_mahasiswa_tidak_boleh_masuk(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'mahasiswa']))
            ->get(route('admin.rpl.index'))
            ->assertRedirect(route('profil.edit'));
    }

    public function test_admin_boleh_masuk(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.rpl.index'))
            ->assertStatus(200);
    }

    // ---------- Daftar label jenis tidak boleh menyimpang ----------

    /**
     * Nama pendek di panel harus punya kunci yang sama persis dengan label yang
     * tersimpan di basis data.
     *
     * Kalau salah satunya bertambah atau berganti kunci, tab di panel akan
     * menyaring nilai yang tidak pernah ada — dan hasilnya kosong tanpa galat
     * apa pun, yang jauh lebih sulit disadari daripada halaman yang rusak.
     */
    public function test_nama_pendek_jenis_selaras_dengan_label_tersimpan(): void
    {
        $this->assertSame(
            array_keys(KonversiController::JENIS_LABEL),
            array_keys(RplLeadController::JENIS_PENDEK),
            'Kunci JENIS_PENDEK harus sama dengan kunci JENIS_LABEL'
        );
    }

    // ---------- Daftar dan ringkasan ----------

    public function test_prospek_muncul_di_daftar(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.id']);

        $this->buka()
            ->assertSee('Siti Aminah')
            ->assertSee('siti@contoh.id')
            ->assertSee('Sistem Informasi');
    }

    public function test_halaman_kosong_menjelaskan_keadaannya(): void
    {
        $this->buka()->assertSee('Belum ada yang mengisi formulir');
    }

    public function test_ringkasan_menghitung_per_jenis(): void
    {
        $this->prospek();
        $this->prospek(['jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang']]);
        $this->prospek(['jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang']]);

        $ringkasan = $this->buka()->viewData('ringkasan');

        $this->assertSame(3, $ringkasan['total']);
        $this->assertSame(1, $ringkasan['per_jenis']['pindahan']);
        $this->assertSame(2, $ringkasan['per_jenis']['alih_jenjang']);
        $this->assertSame(0, $ringkasan['lainnya']);
    }

    /**
     * Baris lama yang jenisnya tidak dikenali tetap terhitung di total.
     *
     * Menjumlah total dari angka per jenis akan diam-diam menghilangkannya, dan
     * panel akan melaporkan prospek lebih sedikit daripada yang sebenarnya ada.
     */
    public function test_jenis_yang_tidak_dikenali_tetap_terhitung(): void
    {
        $this->prospek();
        $this->prospek(['jenis_rpl' => '']);

        $ringkasan = $this->buka()->viewData('ringkasan');

        $this->assertSame(2, $ringkasan['total']);
        $this->assertSame(1, $ringkasan['lainnya']);
    }

    /**
     * Baris berjenis NULL dan berjenis string kosong tidak boleh saling
     * menimpa.
     *
     * Keduanya sama-sama "tidak dikenali", tetapi SQL mengelompokkannya
     * terpisah. Mengambil hasilnya dengan pluck menjadikan nilai kolom sebagai
     * kunci larik PHP, dan di sana kunci null berubah jadi string kosong —
     * salah satunya hilang, dan totalnya diam-diam lebih kecil daripada jumlah
     * prospek sebenarnya.
     */
    public function test_jenis_null_dan_kosong_sama_sama_terhitung(): void
    {
        $this->prospek(['jenis_rpl' => null]);
        $this->prospek(['email' => 'b@contoh.id', 'jenis_rpl' => '']);

        $ringkasan = $this->buka()->viewData('ringkasan');

        $this->assertSame(2, $ringkasan['total']);
        $this->assertSame(2, $ringkasan['lainnya']);
    }

    // ---------- Cakupan penyaring ----------

    /**
     * Tab jenis menyaring DAFTARNYA SAJA.
     *
     * Kartu per jenis adalah perbandingan antar jenis. Kalau ikut tersaring,
     * tab "Transfer S1" akan melaporkan "Alih Jenjang D3: 0" untuk data yang
     * sebenarnya sehat — dan angka itu tampak meyakinkan.
     */
    public function test_ringkasan_tidak_ikut_tersaring_jenis(): void
    {
        $this->prospek();
        $this->prospek(['jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang']]);
        $this->prospek(['jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang']]);

        foreach ([null, 'pindahan', 'alih_jenjang'] as $jenis) {
            $ringkasan = $this->buka(array_filter(['jenis' => $jenis]))->viewData('ringkasan');

            $this->assertSame(3, $ringkasan['total']);
            $this->assertSame(1, $ringkasan['per_jenis']['pindahan']);
            $this->assertSame(2, $ringkasan['per_jenis']['alih_jenjang']);
        }
    }

    public function test_tab_jenis_menyaring_daftarnya(): void
    {
        $this->prospek(['nama' => 'Orang Transfer']);
        $this->prospek([
            'nama' => 'Orang Alih Jenjang',
            'email' => 'lain@contoh.id',
            'jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang'],
        ]);

        $this->buka(['jenis' => 'pindahan'])
            ->assertSee('Orang Transfer')
            ->assertDontSee('Orang Alih Jenjang');
    }

    /** Nilai jenis di luar daftar jatuh ke "semua", bukan galat. */
    public function test_jenis_asing_menampilkan_semua(): void
    {
        $this->prospek(['nama' => 'Orang Transfer']);
        $this->prospek([
            'nama' => 'Orang Alih Jenjang',
            'email' => 'lain@contoh.id',
            'jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang'],
        ]);

        $this->buka(['jenis' => 'entah-apa'])
            ->assertSee('Orang Transfer')
            ->assertSee('Orang Alih Jenjang');
    }

    /** Rentang menyaring ringkasan juga, bukan hanya daftarnya. */
    public function test_rentang_menyaring_ringkasan_juga(): void
    {
        $this->prospek();
        $lama = $this->prospek(['email' => 'lama@contoh.id']);
        $lama->forceFill(['created_at' => Carbon::now()->subDays(200)])->save();

        $this->assertSame(2, $this->buka()->viewData('ringkasan')['total']);
        $this->assertSame(1, $this->buka(['rentang' => '30'])->viewData('ringkasan')['total']);
    }

    // ---------- Pencarian ----------

    public function test_pencarian_menemukan_nama_email_dan_nomor(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.id', 'whatsapp' => '081298765432']);
        $this->prospek(['nama' => 'Budi Lain', 'email' => 'budi2@contoh.id', 'whatsapp' => '081211112222']);

        foreach (['Siti', 'siti@contoh.id', '81298765432'] as $kata) {
            $this->buka(['cari' => $kata])
                ->assertSee('Siti Aminah')
                ->assertDontSee('Budi Lain');
        }
    }

    /**
     * Nomor yang disalin lengkap dengan +62 dan tanda hubung tetap ketemu.
     *
     * Tanpa pengambilan digit intinya, pencarian nomor nyaris selalu gagal —
     * padahal justru nomor yang paling sering disalin dari WhatsApp.
     */
    public function test_pencarian_nomor_mengabaikan_tanda_baca_dan_awalan(): void
    {
        $this->prospek(['nama' => 'Siti Aminah', 'whatsapp' => '081298765432']);

        $this->buka(['cari' => '+62 812-9876-5432'])->assertSee('Siti Aminah');
    }

    /** Pencarian ikut menyaring ringkasan, dan halamannya mengatakan itu. */
    public function test_pencarian_menyaring_ringkasan_dan_mengatakannya(): void
    {
        $this->prospek(['nama' => 'Siti Aminah']);
        $this->prospek(['nama' => 'Budi Lain', 'email' => 'budi2@contoh.id']);

        $halaman = $this->buka(['cari' => 'Siti']);

        $this->assertSame(1, $halaman->viewData('ringkasan')['total']);
        $halaman->assertSee('Angka dan grafik di bawah ikut disaring');
    }

    // ---------- Grafik ----------

    public function test_grafik_bulanan_memecah_menurut_jenis(): void
    {
        $this->prospek();
        $this->prospek(['email' => 'b@contoh.id', 'jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang']]);

        $bulanan = $this->buka()->viewData('bulanan');

        $this->assertCount(1, $bulanan);
        $this->assertSame(2, $bulanan[0]['total']);
        $this->assertSame(1, $bulanan[0]['per_jenis']['pindahan']);
        $this->assertSame(1, $bulanan[0]['per_jenis']['alih_jenjang']);
    }

    public function test_sebaran_prodi_diurut_dari_terbanyak(): void
    {
        $this->prospek(['prodi_cocok' => 'Informatika']);
        $this->prospek(['email' => 'b@contoh.id', 'prodi_cocok' => 'Informatika']);
        $this->prospek(['email' => 'c@contoh.id', 'prodi_cocok' => 'Manajemen']);

        $perProdi = $this->buka()->viewData('perProdi');

        $this->assertSame('Informatika', $perProdi[0]['label']);
        $this->assertSame(2, $perProdi[0]['jumlah']);
        $this->assertSame('Manajemen', $perProdi[1]['label']);
    }

    /**
     * Prospek tanpa hasil cocok dikumpulkan, bukan dibuang.
     *
     * Banyaknya orang yang tidak menemukan padanan adalah angka yang perlu
     * dilihat — itulah mata kuliah yang belum terdata. Barisnya juga selalu di
     * bawah: ia bukan prodi, dan diurutkan bersama prodi lain akan terbaca
     * seolah setara.
     */
    public function test_prospek_tanpa_hasil_cocok_dikumpulkan_di_baris_terakhir(): void
    {
        $this->prospek(['prodi_cocok' => '']);
        $this->prospek(['email' => 'b@contoh.id', 'prodi_cocok' => null]);
        $this->prospek(['email' => 'c@contoh.id', 'prodi_cocok' => 'Informatika']);

        $perProdi = $this->buka()->viewData('perProdi');
        $terakhir = end($perProdi);

        $this->assertTrue($terakhir['tanpa_hasil']);
        $this->assertSame(2, $terakhir['jumlah']);
    }

    // ---------- Ketahanan terhadap isi input_mk ----------

    /**
     * Satu baris dengan input_mk rusak tidak boleh menjatuhkan seluruh panel.
     *
     * Kolomnya diisi dari halaman publik dan sudah terkumpul sejak September
     * tanpa pernah dibaca, jadi tidak ada yang tahu pasti seluruh isinya
     * berbentuk benar.
     */
    public function test_baris_dengan_input_mk_rusak_tidak_menjatuhkan_halaman(): void
    {
        $this->prospek(['nama' => 'Isi Rusak', 'input_mk' => 'ini bukan json']);
        $this->prospek(['nama' => 'Isi Kosong', 'email' => 'b@contoh.id', 'input_mk' => null]);
        $this->prospek(['nama' => 'Isi Aneh', 'email' => 'c@contoh.id', 'input_mk' => '{"selected":"bukan array"}']);

        $this->buka()
            ->assertSee('Isi Rusak')
            ->assertSee('Isi Kosong')
            ->assertSee('Isi Aneh');
    }

    public function test_jumlah_mata_kuliah_dihitung_dari_kedua_sumbernya(): void
    {
        $lead = $this->prospek(['input_mk' => json_encode([
            'selected' => ['A', 'B', 'C'],
            'freetext' => [
                ['input' => 'D', 'status' => 'cocok'],
                ['input' => 'E', 'status' => 'tidak_cocok'],
            ],
        ])]);

        $this->assertSame(5, $lead->jumlahMataKuliah());
        $this->assertSame(['E'], $lead->mataKuliahTidakCocok());
    }

    /** Mata kuliah yang tidak ketemu padanannya dikumpulkan di bawah daftar. */
    public function test_mata_kuliah_tanpa_padanan_dirangkum(): void
    {
        $this->prospek(['input_mk' => json_encode([
            'selected' => [],
            'freetext' => [['input' => 'Kalkulus Peubah Banyak', 'match' => null, 'status' => 'tidak_cocok']],
        ])]);

        $this->buka()
            ->assertSee('Mata kuliah yang belum ditemukan padanannya')
            ->assertSee('Kalkulus Peubah Banyak');
    }

    // ---------- Tautan dan navigasi ----------

    // ---------- Pengelompokan per orang ----------

    /**
     * Satu orang yang mengisi berkali-kali jadi SATU baris.
     *
     * Tanpa ini daftarnya terbaca seolah ada belasan prospek padahal orangnya
     * satu, dan admin menghubungi nomor yang sama berulang kali.
     */
    public function test_pengisian_berulang_dari_nomor_sama_jadi_satu_baris(): void
    {
        $this->prospek(['nama' => 'Budi Lama', 'whatsapp' => '081234567890']);
        $this->prospek(['nama' => 'Budi Baru', 'email' => 'b@contoh.id', 'whatsapp' => '081234567890']);
        $this->prospek(['nama' => 'Orang Lain', 'email' => 'c@contoh.id', 'whatsapp' => '081299998888']);

        $orang = $this->buka()->viewData('orang');

        $this->assertSame(2, $orang->total(), 'Tiga pengisian dari dua nomor harus jadi dua baris');

        $ringkasan = $this->buka()->viewData('ringkasan');
        $this->assertSame(3, $ringkasan['total'], 'Jumlah pengisian tetap tiga');
        $this->assertSame(2, $ringkasan['orang'], 'Orangnya dua');
    }

    /**
     * Nomor yang ditulis berbeda-beda tetap dihitung sebagai orang yang sama.
     *
     * "081234567890", "+62 812-3456-7890", dan "6281234567890" adalah nomor yang
     * sama. Mencocokkan teksnya apa adanya akan melewatkan hampir semua
     * pengulangan — pengelompokan yang bisa ditembus hanya dengan menambah satu
     * tanda hubung tidak mengelompokkan apa pun.
     */
    public function test_nomor_yang_ditulis_beragam_tetap_satu_orang(): void
    {
        foreach (['081234567890', '+62 812-3456-7890', '6281234567890'] as $i => $nomor) {
            $this->prospek(['email' => "orang{$i}@contoh.id", 'whatsapp' => $nomor]);
        }

        $this->assertSame(1, $this->buka()->viewData('orang')->total());
        $this->assertSame(3, $this->buka()->viewData('ringkasan')['total']);
    }

    /**
     * Wakil tiap kelompok adalah pengisian TERAKHIR.
     *
     * Di situlah nama, prodi, dan mata kuliah yang paling mutakhir berada —
     * memakai yang pertama berarti menindaklanjuti orang dengan data yang sudah
     * dia perbaiki sendiri.
     */
    public function test_baris_memakai_pengisian_terakhir_sebagai_wakilnya(): void
    {
        // Nomor yang sama di kedua pengisian: yang diuji justru pemilihan wakil
        // di dalam satu kelompok.
        $lama = $this->prospek([
            'nama' => 'Budi Lama',
            'whatsapp' => '081234567890',
            'prodi_cocok' => 'Manajemen',
        ]);
        $lama->forceFill(['created_at' => Carbon::now()->subDays(3)])->save();

        $this->prospek([
            'nama' => 'Budi Baru',
            'whatsapp' => '081234567890',
            'prodi_cocok' => 'Informatika',
        ]);

        $orang = $this->buka()->viewData('orang');
        $wakil = $orang->items()[0]['wakil'];

        $this->assertSame('Budi Baru', $wakil->nama);
        $this->assertSame('Informatika', $wakil->prodi_cocok);
        $this->assertSame(2, $orang->items()[0]['jumlah']);
    }

    /**
     * Nomor yang tidak bisa dibakukan BERDIRI SENDIRI, tidak disatukan.
     *
     * Menganggap semua nomor rusak sebagai satu orang akan menggabungkan
     * orang-orang yang tidak ada hubungannya, lalu menyembunyikan sebagian
     * besar dari mereka di balik satu baris.
     */
    public function test_nomor_rusak_tidak_digabung_jadi_satu_orang(): void
    {
        $this->prospek(['nama' => 'Rusak Satu', 'whatsapp' => '123']);
        $this->prospek(['nama' => 'Rusak Dua', 'email' => 'b@contoh.id', 'whatsapp' => '0']);

        $orang = $this->buka()->viewData('orang');

        $this->assertSame(2, $orang->total());
        $this->buka()->assertSee('Rusak Satu')->assertSee('Rusak Dua');
    }

    public function test_halaman_menjelaskan_beda_pengisian_dan_orang(): void
    {
        $this->prospek(['whatsapp' => '081234567890']);
        $this->prospek(['email' => 'b@contoh.id', 'whatsapp' => '081234567890']);

        $this->buka()->assertSee('Satu baris = satu orang');
    }

    /** Riwayat pengisiannya tetap bisa dibaca, tidak hilang karena digabung. */
    public function test_riwayat_tiap_pengisian_tetap_tersimpan_di_barisnya(): void
    {
        $this->prospek(['whatsapp' => '081234567890', 'input_mk' => json_encode([
            'selected' => ['Mata Kuliah Pertama'], 'freetext' => [],
        ])]);
        $this->prospek(['email' => 'b@contoh.id', 'whatsapp' => '081234567890', 'input_mk' => json_encode([
            'selected' => ['Mata Kuliah Kedua'], 'freetext' => [],
        ])]);

        $this->buka()
            ->assertSee('Mata Kuliah Pertama')
            ->assertSee('Mata Kuliah Kedua')
            ->assertSee('Rincian 2 pengisian');
    }

    /** Email berbeda pada nomor yang sama perlu terlihat, bukan tertutup. */
    public function test_email_berbeda_pada_nomor_sama_ditandai(): void
    {
        $this->prospek(['whatsapp' => '081234567890', 'email' => 'awal@contoh.id']);
        $this->prospek(['whatsapp' => '081234567890', 'email' => 'beda@contoh.id']);

        $this->buka()->assertSee('awal@contoh.id');
    }

    // ---------- Tombol follow up ----------

    public function test_tombol_follow_up_membawa_pesan_pembuka(): void
    {
        $this->prospek([
            'nama' => 'Budi Santoso',
            'whatsapp' => '081234567890',
            'prodi_cocok' => 'Sistem Informasi',
        ]);

        $html = $this->buka()->assertSee('Follow up')->getContent();

        $this->assertStringContainsString('https://wa.me/6281234567890?text=', $html);
        // Nama depan saja, dan prodinya ikut disebut.
        $this->assertStringContainsString(rawurlencode('Halo Budi'), $html);
        $this->assertStringContainsString(rawurlencode('Sistem Informasi'), $html);
    }

    /**
     * Prospek tanpa hasil cocok memakai kalimat tersendiri.
     *
     * Kalimat berisi "cocok ke prodi ." terbaca seperti pesan salah kirim —
     * justru ke orang yang paling perlu diyakinkan.
     */
    public function test_pesan_follow_up_tanpa_prodi_memakai_kalimat_lain(): void
    {
        $lead = $this->prospek(['prodi_cocok' => '']);

        $pesan = $lead->pesanFollowUp();

        $this->assertStringContainsString('belum ketemu padanannya', $pesan);
        $this->assertStringNotContainsString('cocok ke prodi', $pesan);
        $this->assertStringNotContainsString(':prodi', $pesan);
    }

    /** Tidak ada penanda yang tertinggal belum tergantikan. */
    public function test_pesan_follow_up_tidak_menyisakan_penanda(): void
    {
        foreach (['Sistem Informasi', ''] as $prodi) {
            $pesan = $this->prospek([
                'email' => 'p'.strlen($prodi).'@contoh.id',
                'prodi_cocok' => $prodi,
            ])->pesanFollowUp();

            foreach ([':nama', ':cs', ':prodi'] as $penanda) {
                $this->assertStringNotContainsString($penanda, $pesan);
            }

            $this->assertStringContainsString((string) config('kontak.cs.nama'), $pesan);
        }
    }

    /** Nomor yang tidak bisa dibuka di WhatsApp tombolnya dimatikan. */
    public function test_tombol_follow_up_mati_untuk_nomor_yang_tidak_terpakai(): void
    {
        $this->prospek(['nama' => 'Nomor Rusak', 'whatsapp' => '123']);

        $this->buka()->assertSee('disabled', false);
    }

    public function test_nama_kosong_tetap_menghasilkan_sapaan(): void
    {
        $this->assertStringContainsString(
            'Halo Kak',
            $this->prospek(['nama' => ' '])->pesanFollowUp()
        );
    }

    // ---------- Penanda sudah / belum dichat ----------

    public function test_prospek_baru_berstatus_belum_dichat(): void
    {
        $this->assertSame('pending', $this->prospek()->status);
    }

    public function test_menandai_sudah_dichat(): void
    {
        $lead = $this->prospek();

        $this->actingAs($this->admin())
            ->patch(route('admin.rpl.contacted', $lead->id))
            ->assertRedirect();

        $this->assertSame('contacted', $lead->fresh()->status);
    }

    public function test_tanda_bisa_dibatalkan(): void
    {
        $lead = $this->prospek(['status' => 'contacted']);

        $this->actingAs($this->admin())
            ->patch(route('admin.rpl.pending', $lead->id))
            ->assertRedirect();

        $this->assertSame('pending', $lead->fresh()->status);
    }

    /**
     * Menandai berlaku untuk SELURUH pengisian dari orang yang sama.
     *
     * Yang dihubungi adalah orangnya. Menandai satu baris saja membuat
     * pengisian lain dari nomor yang sama tetap tampak belum ditindaklanjuti,
     * dan karena daftarnya satu baris per orang, bedanya baru ketahuan saat
     * rinciannya dibuka.
     */
    public function test_menandai_berlaku_untuk_seluruh_pengisian_orang_itu(): void
    {
        $satu = $this->prospek(['whatsapp' => '081234567890']);
        $dua = $this->prospek(['whatsapp' => '+62 812-3456-7890']);
        $lain = $this->prospek(['whatsapp' => '081299998888']);

        $this->actingAs($this->admin())->patch(route('admin.rpl.contacted', $dua->id));

        $this->assertSame('contacted', $satu->fresh()->status, 'Pengisian lain dari nomor yang sama harus ikut');
        $this->assertSame('contacted', $dua->fresh()->status);
        $this->assertSame('pending', $lain->fresh()->status, 'Nomor lain tidak boleh ikut tertandai');
    }

    /** Nomor rusak berdiri sendiri — satu klik tidak boleh menandai orang lain. */
    public function test_menandai_nomor_rusak_tidak_menyeret_baris_lain(): void
    {
        $rusak = $this->prospek(['whatsapp' => '123']);
        $rusakLain = $this->prospek(['whatsapp' => '0']);

        $this->actingAs($this->admin())->patch(route('admin.rpl.contacted', $rusak->id));

        $this->assertSame('contacted', $rusak->fresh()->status);
        $this->assertSame('pending', $rusakLain->fresh()->status);
    }

    /**
     * Status kelompok dibaca dari pengisian TERAKHIR.
     *
     * Orang yang sudah dichat lalu mengisi formulir lagi memang perlu
     * ditindaklanjuti ulang: pengisian barunya masuk sebagai pending, dan ia
     * kembali muncul di daftar kerja dengan sendirinya.
     */
    public function test_mengisi_lagi_sesudah_dichat_kembali_ke_daftar_kerja(): void
    {
        $lama = $this->prospek(['whatsapp' => '081234567890', 'status' => 'contacted']);
        $lama->forceFill(['created_at' => Carbon::now()->subDays(3)])->save();

        $this->assertSame(1, $this->buka(['status' => 'contacted'])->viewData('orang')->total());

        // Pengisian baru dari nomor yang sama, berstatus pending.
        $this->prospek(['whatsapp' => '081234567890']);

        $this->assertSame(0, $this->buka(['status' => 'contacted'])->viewData('orang')->total());
        $this->assertSame(1, $this->buka(['status' => 'pending'])->viewData('orang')->total());
    }

    // ---------- Cakupan tab status ----------

    public function test_tab_status_menyaring_daftarnya(): void
    {
        $this->prospek(['nama' => 'Sudah Dichat', 'status' => 'contacted']);
        $this->prospek(['nama' => 'Belum Dichat']);

        $this->buka(['status' => 'pending'])
            ->assertSee('Belum Dichat')
            ->assertDontSee('Sudah Dichat');

        $this->buka(['status' => 'contacted'])
            ->assertSee('Sudah Dichat')
            ->assertDontSee('Belum Dichat');
    }

    /**
     * Tab status TIDAK ikut menyaring ringkasan.
     *
     * Tiga dari empat kartunya adalah perbandingan antar status. Kalau ikut
     * tersaring, tab "Belum dichat" akan melaporkan "Sudah dichat: 0" untuk
     * data yang sebenarnya sehat — dan angka itu tampak meyakinkan.
     */
    public function test_ringkasan_tidak_ikut_tersaring_status(): void
    {
        $this->prospek(['status' => 'contacted']);
        $this->prospek(['status' => 'contacted']);
        $this->prospek();

        foreach ([null, 'pending', 'contacted'] as $status) {
            $ringkasan = $this->buka(array_filter(['status' => $status]))->viewData('ringkasan');

            $this->assertSame(3, $ringkasan['orang']);
            $this->assertSame(2, $ringkasan['sudah']);
            $this->assertSame(1, $ringkasan['belum']);
            $this->assertSame(67, $ringkasan['persen_sudah']);
        }
    }

    /** Nilai status di luar daftar jatuh ke "semua", bukan galat. */
    public function test_status_asing_menampilkan_semua(): void
    {
        $this->prospek(['nama' => 'Sudah Dichat', 'status' => 'contacted']);
        $this->prospek(['nama' => 'Belum Dichat']);

        $this->buka(['status' => 'entah-apa'])
            ->assertSee('Sudah Dichat')
            ->assertSee('Belum Dichat');
    }

    /** Tab dan penyaring jenis bisa dipakai bersamaan. */
    public function test_tab_status_dan_penyaring_jenis_bekerja_bersama(): void
    {
        $this->prospek(['nama' => 'Target Tepat', 'status' => 'contacted']);
        $this->prospek([
            'nama' => 'Jenis Lain',
            'status' => 'contacted',
            'jenis_rpl' => KonversiController::JENIS_LABEL['alih_jenjang'],
        ]);
        $this->prospek(['nama' => 'Belum Dichat']);

        $this->buka(['status' => 'contacted', 'jenis' => 'pindahan'])
            ->assertSee('Target Tepat')
            ->assertDontSee('Jenis Lain')
            ->assertDontSee('Belum Dichat');
    }

    /** Tab "Belum dichat" yang kosong berarti selesai, bukan tanpa data. */
    public function test_tab_belum_dichat_yang_kosong_mengatakan_sudah_selesai(): void
    {
        $this->prospek(['status' => 'contacted']);

        $this->buka(['status' => 'pending'])->assertSee('Semua prospek sudah dichat');
    }

    // ---------- Penyaring ikut kembali setelah menandai ----------

    /**
     * Admin yang menandai dari halaman tertentu kembali ke sana.
     *
     * Tanpa ini ia dilempar ke halaman 1 tab "Semua" dan harus menyusun ulang
     * penyaringnya setiap kali menandai satu baris.
     */
    public function test_penyaring_ikut_kembali_setelah_menandai(): void
    {
        $lead = $this->prospek();

        $this->actingAs($this->admin())
            ->patch(
                route('admin.rpl.contacted', $lead->id).'?status=pending&jenis=pindahan&rentang=30',
            )
            ->assertRedirect(route('admin.rpl.index', [
                'rentang' => '30',
                'jenis' => 'pindahan',
                'status' => 'pending',
            ]));
    }

    /** Tautan tab membawa penyaring jenis yang sedang dipilih, dan sebaliknya. */
    public function test_tautan_tab_membawa_penyaring_jenis(): void
    {
        $this->prospek();

        $html = $this->buka(['jenis' => 'pindahan'])->getContent();

        $this->assertStringContainsString('jenis=pindahan&amp;status=contacted', $html);
    }

    /**
     * Tautan tab tidak membawa nomor halaman.
     *
     * Berpindah tab sambil tetap di halaman 7 bisa mendarat di luar jangkauan
     * tab yang lebih pendek, dan halaman kosong di sana terbaca sebagai "tidak
     * ada prospeknya" — kebalikan dari kenyataannya.
     */
    public function test_tautan_tab_tidak_membawa_nomor_halaman(): void
    {
        // Dua puluh ORANG, bukan dua puluh pengisian: pembantu prospek() sudah
        // memberi nomor berbeda tiap kali, jadi tiap baris berdiri sendiri dan
        // halaman kedua benar-benar ada.
        foreach (range(1, 20) as $i) {
            $this->prospek();
        }

        $html = $this->buka(['page' => 2])->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/href="[^"]*admin\/konversi\?[^"]*page=[^"]*jenis=/',
            $html,
            'Tautan tab tidak boleh membawa page'
        );
    }

    public function test_menu_konversi_ada_di_sidebar(): void
    {
        $this->buka()->assertSee(route('admin.rpl.index'), false)->assertSee('Konversi MK');
    }
}

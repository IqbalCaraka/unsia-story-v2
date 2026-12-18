<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CallbackRequestController;
use App\Models\CallbackRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tab status pada daftar permintaan callback.
 *
 * Sebelumnya yang sudah dan belum dihubungi bercampur dalam satu daftar, dan
 * admin harus memilahnya dengan mata. Tab ini memisahkannya.
 *
 * YANG PALING MUDAH RUSAK DI SINI ADALAH CAKUPANNYA. Rentang dan pencarian
 * menyaring segalanya — daftar, ringkasan, dan kedua grafik. Status sengaja
 * TIDAK: tiga dari empat kartu ringkasan adalah perbandingan antar status, dan
 * grafik bulanannya bertumpuk dua warna menurut status. Menyaring keduanya
 * menurut status membuat tab "Belum" melaporkan "Sudah dihubungi: 0" untuk data
 * yang sebenarnya sehat. Perbedaan itu halus dan tidak terlihat dari kode
 * controller sekilas, jadi dikunci di sini.
 */
class CallbackTabStatusTest extends TestCase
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

    // ------------------------------------------------- penyaringan daftarnya

    public function test_tab_belum_hanya_memuat_yang_pending(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);

        $this->assertSame(['Belum A'], $this->namaYangTampil(['status' => 'pending']));
    }

    public function test_tab_sudah_hanya_memuat_yang_contacted(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);

        $this->assertSame(['Sudah A'], $this->namaYangTampil(['status' => 'contacted']));
    }

    /**
     * TANPA PARAMETER BERARTI "BELUM DITINDAKLANJUTI", bukan seluruh daftar.
     *
     * Ini kebalikan dari perilaku sebelumnya, dan disengaja: pertanyaan yang
     * hampir selalu dibawa admin saat membuka panel ini adalah "siapa yang
     * belum saya hubungi". Membuka pada daftar bercampur memaksanya menekan
     * satu tab lebih dulu setiap kali, dan yang lupa menekannya akan membaca
     * daftar itu sebagai antrean kerja padahal sebagian besar isinya selesai.
     */
    public function test_tanpa_parameter_membuka_tab_belum_ditindaklanjuti(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);
        $this->permintaan(['nama' => 'WA Mati', 'status' => 'wa_not_found']);

        $this->assertSame(['Belum A'], $this->namaYangTampil());
    }

    /** "Semua" kini punya nilainya sendiri, sebab ketiadaan parameter sudah terpakai. */
    public function test_tab_semua_memuat_seluruh_status(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);
        $this->permintaan(['nama' => 'WA Mati', 'status' => 'wa_not_found']);

        $this->assertCount(3, $this->namaYangTampil([
            'status' => CallbackRequestController::SEMUA,
        ]));
    }

    /**
     * Nilai asing jatuh ke tab kerja, bukan ke seluruh daftar.
     *
     * Alamat panel ini bisa diketik atau terbawa dari tautan lama, dan halaman
     * yang menolak terbuka lebih merepotkan daripada tab yang meleset. Yang
     * dituju saat meleset adalah tab bawaannya — sama seperti membukanya tanpa
     * parameter sama sekali.
     */
    public function test_status_asing_jatuh_ke_tab_bawaan(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);

        foreach (['PENDING', 'ngawur', '', '1', 'pending OR 1=1'] as $asing) {
            $this->assertSame(
                ['Belum A'],
                $this->namaYangTampil(['status' => $asing]),
                "status=$asing seharusnya memulangkan tab bawaan"
            );
        }
    }

    // ---------- WA tidak ditemukan ----------

    public function test_tab_wa_tidak_ditemukan_menyaring_daftarnya(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'WA Mati', 'status' => 'wa_not_found']);

        $this->assertSame(['WA Mati'], $this->namaYangTampil(['status' => 'wa_not_found']));
    }

    public function test_menandai_wa_tidak_ditemukan(): void
    {
        $cb = $this->permintaan(['status' => 'pending']);

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.wa-tidak-ada', $cb->id))
            ->assertRedirect();

        $this->assertSame('wa_not_found', $cb->fresh()->status);
    }

    public function test_tanda_wa_tidak_ditemukan_bisa_dibatalkan(): void
    {
        $cb = $this->permintaan(['status' => 'wa_not_found']);

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.pending', $cb->id))
            ->assertRedirect();

        $this->assertSame('pending', $cb->fresh()->status);
    }

    /**
     * Totalnya dijumlah dari SELURUH status.
     *
     * Dulu ia dihitung sebagai sudah + belum, dan itu benar selama statusnya
     * memang cuma dua. Begitu yang ketiga ada, totalnya diam-diam lebih kecil
     * daripada isi tabelnya — selisihnya persis sebanyak baris yang paling baru
     * ditandai.
     */
    public function test_total_menghitung_status_ketiga(): void
    {
        $this->permintaan(['status' => 'pending']);
        $this->permintaan(['status' => 'contacted']);
        $this->permintaan(['status' => 'wa_not_found']);

        $ringkasan = $this->buka()->viewData('ringkasan');

        $this->assertSame(3, $ringkasan['total']);
        $this->assertSame(1, $ringkasan['wa_tidak_ada']);
    }

    /**
     * Nomor yang tidak ditemukan TIDAK ikut jadi penyebut persentase.
     *
     * Ia bukan kegagalan menghubungi melainkan nomor yang memang tidak pernah
     * bisa dihubungi. Memasukkannya ke penyebut menahan angka ini di bawah
     * tanpa sebab yang bisa diperbaiki, dan membuat satu-satunya cara
     * menaikkannya adalah menandai nomor mati sebagai terhubungi.
     */
    public function test_persentase_mengabaikan_nomor_yang_tidak_ditemukan(): void
    {
        $this->permintaan(['status' => 'contacted']);
        $this->permintaan(['status' => 'pending']);

        // Tanpa baris ketiga: 1 dari 2 = 50%.
        $this->assertSame(50, $this->buka()->viewData('ringkasan')['persen_sudah']);

        // Tiga nomor mati ditambahkan. Persentasenya tidak boleh bergerak.
        foreach (range(1, 3) as $i) {
            $this->permintaan(['status' => 'wa_not_found']);
        }

        $ringkasan = $this->buka()->viewData('ringkasan');

        $this->assertSame(50, $ringkasan['persen_sudah'], 'Nomor mati tidak boleh menurunkan persentase');
        $this->assertSame(2, $ringkasan['bisa_dihubungi']);
        $this->assertSame(5, $ringkasan['total']);
    }

    /** Grafik bulanannya memecah ketiga status, bukan melebur yang ketiga ke "belum". */
    public function test_grafik_bulanan_memisahkan_status_ketiga(): void
    {
        $this->permintaan(['status' => 'pending']);
        $this->permintaan(['status' => 'contacted']);
        $this->permintaan(['status' => 'wa_not_found']);

        $bulanan = $this->buka()->viewData('bulanan');
        $terakhir = end($bulanan);

        $this->assertSame(1, $terakhir['sudah']);
        $this->assertSame(1, $terakhir['belum']);
        $this->assertSame(1, $terakhir['wa_tidak_ada']);
        $this->assertSame(3, $terakhir['total']);
    }

    // ------------------------------------------------ cakupan: HANYA daftarnya

    /**
     * Inti berkas uji ini.
     *
     * Kalau status ikut menyaring ringkasan, tab "Belum" akan melaporkan nol
     * pada kartu "Sudah dihubungi" dan nol persen pada "Terhubungi" — dan
     * angka itu akan dipercaya, sebab tidak ada yang terlihat rusak.
     */
    public function test_ringkasan_tidak_ikut_tersaring_status(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);
        $this->permintaan(['nama' => 'Sudah B', 'status' => 'contacted']);

        foreach ([null, 'pending', 'contacted'] as $status) {
            $ringkasan = $this->buka(array_filter(['status' => $status]))
                ->viewData('ringkasan');

            $this->assertSame(3, $ringkasan['total'], "total meleset di tab $status");
            $this->assertSame(2, $ringkasan['sudah'], "sudah meleset di tab $status");
            $this->assertSame(1, $ringkasan['belum'], "belum meleset di tab $status");
            $this->assertSame(67, $ringkasan['persen_sudah'], "persentase meleset di tab $status");
        }
    }

    /**
     * Grafik bulanan bertumpuk dua warna menurut status. Disaring menurut
     * status, ia tinggal satu warna dan kehilangan seluruh maksudnya.
     */
    public function test_grafik_bulanan_tidak_ikut_tersaring_status(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending'], '2026-12-05 09:00');
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted'], '2026-12-06 09:00');

        foreach ([null, 'pending', 'contacted'] as $status) {
            $bulanan = $this->buka(array_filter(['status' => $status]))->viewData('bulanan');

            $desember = collect($bulanan)->firstWhere('kunci', '2026-12');

            $this->assertNotNull($desember, "Desember hilang di tab $status");
            $this->assertSame(1, $desember['sudah'], "sudah meleset di tab $status");
            $this->assertSame(1, $desember['belum'], "belum meleset di tab $status");
        }
    }

    public function test_grafik_rentang_waktu_tidak_ikut_tersaring_status(): void
    {
        $this->permintaan(['status' => 'pending', 'waktu_hubungi' => '08:00 - 10:00']);
        $this->permintaan(['status' => 'contacted', 'waktu_hubungi' => '08:00 - 10:00']);

        foreach ([null, 'pending', 'contacted'] as $status) {
            $perWaktu = $this->buka(array_filter(['status' => $status]))->viewData('perWaktu');

            $pagi = collect($perWaktu)->firstWhere('label', '08:00 - 10:00');

            $this->assertSame(2, $pagi['jumlah'], "sebaran waktu meleset di tab $status");
        }
    }

    // ------------------------------------------- bersanding dengan penyaring lain

    /**
     * Status dan rentang tanggal harus berlaku BERSAMAAN, bukan saling
     * membatalkan — kesalahan yang sama pernah hampir terjadi pada pencarian
     * karena orWhere-nya tidak dibungkus.
     */
    public function test_status_tidak_membatalkan_rentang_tanggal(): void
    {
        $this->permintaan(['nama' => 'Baru Belum', 'status' => 'pending'], Carbon::now('Asia/Jakarta')->subDays(3)->format('Y-m-d H:i'));
        $this->permintaan(['nama' => 'Lama Belum', 'status' => 'pending'], Carbon::now('Asia/Jakarta')->subDays(200)->format('Y-m-d H:i'));

        $this->assertSame(
            ['Baru Belum'],
            $this->namaYangTampil(['status' => 'pending', 'rentang' => '30'])
        );
    }

    public function test_status_tidak_membatalkan_pencarian(): void
    {
        $this->permintaan(['nama' => 'Budi Belum', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Siti Belum', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Budi Sudah', 'status' => 'contacted']);

        $this->assertSame(
            ['Budi Belum'],
            $this->namaYangTampil(['status' => 'pending', 'cari' => 'Budi'])
        );
    }

    // -------------------------------------------------------- tabnya di layar

    public function test_ketiga_tab_tergambar(): void
    {
        $html = $this->buka()->getContent();

        foreach (CallbackRequestController::STATUS as $label) {
            $this->assertStringContainsString($label, $html, "Tab $label tidak tergambar");
        }

        $this->assertStringContainsString('Semua', $html, 'Tab Semua tidak tergambar');
    }

    /**
     * Angka di tiap tab diambil dari ringkasan, jadi ia mengikuti rentang dan
     * pencarian yang sedang aktif — bukan selalu jumlah seluruh tabel.
     */
    public function test_angka_tab_mengikuti_pencarian(): void
    {
        $this->permintaan(['nama' => 'Budi Belum', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Siti Belum', 'status' => 'pending']);
        $this->permintaan(['nama' => 'Budi Sudah', 'status' => 'contacted']);

        $ringkasan = $this->buka(['cari' => 'Budi'])->viewData('ringkasan');

        $this->assertSame(2, $ringkasan['total']);
        $this->assertSame(1, $ringkasan['belum']);
        $this->assertSame(1, $ringkasan['sudah']);
    }

    /**
     * Tautan antartab tidak boleh membawa nomor halaman.
     *
     * Tiap tab punya jumlah baris sendiri. Pindah dari halaman 4 tab "Semua"
     * ke tab "Belum" yang hanya punya satu halaman akan mendarat di halaman
     * kosong — dan kosongnya terbaca seolah tidak ada yang belum
     * ditindaklanjuti, yaitu kebalikan dari kenyataannya.
     */
    public function test_tautan_antartab_tidak_membawa_nomor_halaman(): void
    {
        foreach (range(1, 20) as $i) {
            $this->permintaan(['nama' => "Pengunjung $i", 'status' => 'contacted']);
        }
        $this->permintaan(['nama' => 'Satu-satunya Belum', 'status' => 'pending']);

        $html = $this->buka(['page' => 2])->getContent();

        preg_match_all('#href="([^"]*status=pending[^"]*)"#', $html, $cocok);

        $this->assertNotEmpty($cocok[1], 'Tautan ke tab Belum tidak ditemukan');

        foreach ($cocok[1] as $tautan) {
            $this->assertStringNotContainsString(
                'page=', $tautan,
                "Tautan tab masih membawa nomor halaman: $tautan"
            );
        }
    }

    /**
     * Tab harus bertahan saat satu baris ditandai.
     *
     * Tanpa ini, menandai satu permintaan dari tab "Belum" melemparkan admin
     * ke daftar campuran — persis keluhan yang membuat tab ini dibuat.
     */
    public function test_tab_bertahan_setelah_menandai_sudah_dihubungi(): void
    {
        $cb = $this->permintaan(['nama' => 'Budi', 'status' => 'pending']);

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.contacted', ['id' => $cb->id, 'status' => 'pending']))
            ->assertRedirect(route('admin.callback.index', ['status' => 'pending']));
    }

    public function test_tab_bertahan_setelah_menghapus(): void
    {
        $cb = $this->permintaan(['nama' => 'Budi', 'status' => 'pending']);

        $this->actingAs($this->admin())
            ->delete(route('admin.callback.destroy', ['id' => $cb->id, 'status' => 'pending']))
            ->assertRedirect(route('admin.callback.index', ['status' => 'pending']));
    }

    /**
     * Tab juga harus bertahan saat tombol rentang ditekan dan saat formulir
     * tanggal dikirim. Formulir GET hanya mengirim isiannya sendiri, jadi
     * tanpa isian tersembunyi, "Terapkan" diam-diam mengembalikan admin ke
     * tab Semua.
     */
    public function test_tab_terbawa_pada_tombol_rentang_dan_formulir(): void
    {
        $html = $this->buka(['status' => 'pending'])->getContent();

        $this->assertMatchesRegularExpression(
            '#<input[^>]*type="hidden"[^>]*name="status"[^>]*value="pending"#',
            $html,
            'Formulir penyaring tidak membawa tab yang sedang dibuka'
        );

        $this->assertMatchesRegularExpression(
            '#href="[^"]*rentang=30[^"]*status=pending#',
            $html,
            'Tombol rentang tidak membawa tab yang sedang dibuka'
        );
    }

    // ------------------------------------------------------ pesan saat kosong

    public function test_tab_belum_yang_kosong_terbaca_sebagai_kabar_baik(): void
    {
        $this->permintaan(['nama' => 'Sudah A', 'status' => 'contacted']);

        $this->buka(['status' => 'pending'])
            ->assertSee('Semua permintaan sudah ditindaklanjuti', false)
            ->assertDontSee('Belum ada permintaan callback', false);
    }

    public function test_tab_sudah_yang_kosong_dibedakan(): void
    {
        $this->permintaan(['nama' => 'Belum A', 'status' => 'pending']);

        $this->buka(['status' => 'contacted'])
            ->assertSee('Belum ada yang ditandai sudah dihubungi', false);
    }

    /**
     * Nihilnya pencarian di dalam tab bisa disebabkan tabnya, bukan kata
     * kuncinya — dan itu harus dikatakan, lengkap dengan jalan keluarnya.
     */
    public function test_pencarian_nihil_di_dalam_tab_menyebutkan_tabnya(): void
    {
        $this->permintaan(['nama' => 'Budi Santoso', 'status' => 'contacted']);

        $this->buka(['status' => 'pending', 'cari' => 'Budi'])
            ->assertSee('Tidak ada yang cocok', false)
            ->assertSee('hanya mencakup tab', false)
            ->assertSee('Cari di semua status', false);
    }
}

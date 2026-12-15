<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Statistik permintaan callback: per bulan dan per rentang waktu.
 *
 * Dua hal paling dijaga di sini.
 *
 * 1. ZONA WAKTU. Waktu tersimpan dalam UTC, pembacanya di WIB — berjarak
 *    tujuh jam. Permintaan yang masuk dini hari tanggal 1 jatuh ke bulan
 *    sebelumnya kalau dikelompokkan apa adanya, dan tidak ada yang terlihat
 *    salah di layar.
 * 2. BULAN KOSONG tetap muncul. Melompatinya membuat jeda sepi terbaca
 *    seolah tidak pernah ada, padahal justru itu yang perlu dilihat.
 */
class CallbackStatistikTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    protected function permintaan(string $waktuWib, string $status = 'pending', string $rentangWaktu = '08:00 - 10:00'): CallbackRequest
    {
        $cb = CallbackRequest::create([
            'nama' => 'Pengunjung',
            'kontak' => '081234567890',
            'tanggal_hubungi' => '2026-12-20',
            'waktu_hubungi' => $rentangWaktu,
            'status' => $status,
        ]);

        // created_at ditulis ulang supaya tesnya bisa menaruh permintaan di
        // bulan tertentu. Ditulis dalam WIB lalu diubah ke UTC, persis seperti
        // yang terjadi saat formulirnya benar-benar dikirim.
        $cb->forceFill([
            'created_at' => Carbon::parse($waktuWib, 'Asia/Jakarta')->utc(),
        ])->save();

        return $cb;
    }

    protected function buka(array $parameter = [])
    {
        return $this->actingAs($this->admin())
            ->get(route('admin.callback.index', $parameter))
            ->assertStatus(200);
    }

    // ------------------------------------------------------------ ringkasan

    public function test_ringkasan_memisahkan_sudah_dan_belum_dihubungi(): void
    {
        $this->permintaan('2026-12-01 09:00', 'contacted');
        $this->permintaan('2026-12-02 09:00', 'contacted');
        $this->permintaan('2026-12-03 09:00', 'pending');

        $ringkasan = $this->buka()->viewData('ringkasan');

        $this->assertSame(3, $ringkasan['total']);
        $this->assertSame(2, $ringkasan['sudah']);
        $this->assertSame(1, $ringkasan['belum']);
        $this->assertSame(67, $ringkasan['persen_sudah']);
    }

    /**
     * Tidak boleh membagi dengan nol di hari pertama.
     *
     * Halaman yang mati saat datanya masih kosong tidak akan pernah dipercaya
     * lagi setelahnya.
     */
    public function test_tidak_error_saat_belum_ada_data(): void
    {
        $this->buka()->assertSee('Statistik permintaan');

        $this->assertSame(0, $this->buka()->viewData('ringkasan')['persen_sudah']);
    }

    // --------------------------------------------------------------- bulanan

    /**
     * Permintaan dini hari tanggal 1 harus masuk bulan itu, bukan bulan
     * sebelumnya.
     *
     * 02:00 WIB tanggal 1 Desember tersimpan sebagai 19:00 UTC 30 November.
     * Inilah kesalahan yang paling mungkin lolos tanpa ketahuan: angkanya
     * hanya meleset satu, dan selalu di perbatasan bulan.
     */
    public function test_pengelompokan_bulan_memakai_zona_wib(): void
    {
        $this->permintaan('2026-12-01 02:00');

        $bulanan = collect($this->buka()->viewData('bulanan'));

        // Diperiksa sebagai pasangan kunci => total, bukan lewat offset
        // langsung. Kalau bulannya meleset, barisnya tidak ada sama sekali dan
        // pembacaan offset akan meledak dengan pesan yang tidak menjelaskan
        // apa pun — padahal pesan itulah yang akan dibaca orang berikutnya.
        $this->assertSame(['2026-12' => 1], $bulanan->pluck('total', 'kunci')->all(),
            'Permintaan dini hari jatuh ke bulan yang salah — zona waktunya tidak diterjemahkan');
    }

    public function test_bulan_tanpa_permintaan_tetap_muncul(): void
    {
        $this->permintaan('2026-09-10 09:00');
        $this->permintaan('2026-12-10 09:00');

        $bulanan = collect($this->buka()->viewData('bulanan'));

        $this->assertSame(['2026-09', '2026-10', '2026-11', '2026-12'],
            $bulanan->pluck('kunci')->all(),
            'Bulan kosong dilompati, sehingga jeda sepi tidak terlihat');

        $this->assertSame(0, $bulanan->firstWhere('kunci', '2026-10')['total']);
    }

    public function test_bulanan_memisahkan_status(): void
    {
        $this->permintaan('2026-12-05 09:00', 'contacted');
        $this->permintaan('2026-12-06 09:00', 'pending');
        $this->permintaan('2026-12-07 09:00', 'pending');

        $desember = collect($this->buka()->viewData('bulanan'))->firstWhere('kunci', '2026-12');

        $this->assertSame(1, $desember['sudah']);
        $this->assertSame(2, $desember['belum']);
        $this->assertSame(3, $desember['total']);
    }

    public function test_nama_bulan_dalam_bahasa_indonesia(): void
    {
        $this->permintaan('2026-12-05 09:00');

        $desember = collect($this->buka()->viewData('bulanan'))->firstWhere('kunci', '2026-12');

        $this->assertSame('Desember 2026', $desember['label_penuh'],
            'Nama bulan tertulis dalam bahasa Inggris di panel berbahasa Indonesia');
    }

    // ------------------------------------------------------------- penyaring

    public function test_penyaring_tanggal_membatasi_semuanya(): void
    {
        $this->permintaan('2026-10-15 09:00');
        $this->permintaan('2026-12-15 09:00');

        $halaman = $this->buka(['dari' => '2026-12-01', 'sampai' => '2026-12-31']);

        $this->assertSame(1, $halaman->viewData('ringkasan')['total']);
        $this->assertCount(1, $halaman->viewData('callbacks'),
            'Daftar di bawah grafik tidak ikut tersaring — dua angka beda di halaman yang sama');
    }

    /**
     * "Sampai 15 Desember" harus memuat seluruh hari itu, bukan berhenti di
     * tengah malamnya.
     */
    public function test_batas_sampai_memuat_hari_itu_sendiri(): void
    {
        $this->permintaan('2026-12-15 23:30');

        $this->assertSame(1,
            $this->buka(['dari' => '2026-12-01', 'sampai' => '2026-12-15'])
                ->viewData('ringkasan')['total'],
            'Permintaan malam hari di tanggal batas ikut terbuang');
    }

    /**
     * Tanggal batas dibaca sebagai WIB, bukan UTC.
     *
     * Permintaan pukul 03:00 WIB 1 Desember tersimpan sebagai 20:00 UTC
     * 30 November. Kalau batasnya dibaca sebagai UTC, ia akan ikut terbuang
     * dari penyaringan "sejak 1 Desember".
     */
    public function test_batas_tanggal_dibaca_sebagai_wib(): void
    {
        $this->permintaan('2026-12-01 03:00');

        $this->assertSame(1,
            $this->buka(['dari' => '2026-12-01'])->viewData('ringkasan')['total'],
            'Batas tanggal dibaca sebagai UTC, sehingga dini hari tanggal 1 terbuang');
    }

    public function test_pilihan_siap_pakai_membatasi_ke_belakang(): void
    {
        $this->permintaan(Carbon::now('Asia/Jakarta')->subDays(5)->format('Y-m-d H:i'));
        $this->permintaan(Carbon::now('Asia/Jakarta')->subDays(200)->format('Y-m-d H:i'));

        $this->assertSame(1, $this->buka(['rentang' => '30'])->viewData('ringkasan')['total']);
        $this->assertSame(2, $this->buka(['rentang' => 'semua'])->viewData('ringkasan')['total']);
    }

    // ---------------------------------------------------------- rentang waktu

    public function test_seluruh_rentang_waktu_muncul_termasuk_yang_nol(): void
    {
        $this->permintaan('2026-12-05 09:00', 'pending', '10:00 - 12:00');

        $perWaktu = collect($this->buka()->viewData('perWaktu'));

        $this->assertCount(count(config('kontak.rentang_waktu')), $perWaktu);
        $this->assertSame(1, $perWaktu->firstWhere('label', '10:00 - 12:00')['jumlah']);
        $this->assertSame(0, $perWaktu->firstWhere('label', '08:00 - 10:00')['jumlah'],
            'Rentang yang belum pernah dipilih harus tetap muncul dengan nilai nol');
    }

    /**
     * Nilai di luar daftar config tidak boleh hilang diam-diam.
     *
     * Kalau hilang, jumlah di grafik ini tidak lagi sama dengan jumlah di
     * kartu ringkasan — dan selisih tanpa penjelasan membuat seluruh
     * halamannya tidak bisa dipercaya.
     */
    public function test_rentang_di_luar_daftar_tetap_dihitung(): void
    {
        $this->permintaan('2026-12-05 09:00', 'pending', '22:00 - 24:00');

        $perWaktu = collect($this->buka()->viewData('perWaktu'));

        $this->assertSame(1, $perWaktu->firstWhere('label', '22:00 - 24:00')['jumlah']);
        $this->assertSame(
            $this->buka()->viewData('ringkasan')['total'],
            $perWaktu->sum('jumlah'),
            'Jumlah di grafik rentang waktu berbeda dari kartu ringkasan'
        );
    }

    // ------------------------------------------------------------- tampilan

    public function test_grafik_tampil_beserta_tabel_angkanya(): void
    {
        $this->permintaan('2026-12-05 09:00', 'contacted');

        $this->buka()
            ->assertSee('Permintaan per bulan')
            ->assertSee('Rentang waktu yang diminta')
            // Identitas seri tidak boleh bergantung warna saja.
            ->assertSee('Sudah dihubungi')
            // Angka pastinya harus bisa diambil tanpa menebak panjang batang.
            ->assertSee('Lihat angkanya dalam tabel')
            ->assertSee('Desember 2026');
    }

    /**
     * Penyaring yang sedang dipakai ikut terbawa setelah tombol ditekan.
     *
     * Tanpa itu, menandai satu permintaan membuang penyaringnya dan admin
     * harus mengatur ulang tiap kali menekan satu tombol.
     */
    public function test_penyaring_terbawa_setelah_menandai(): void
    {
        $cb = $this->permintaan('2026-12-05 09:00');

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.contacted', $cb->id), [], ['referer' => null])
            ->assertRedirect(route('admin.callback.index'));

        $cb2 = $this->permintaan('2026-12-06 09:00');

        $this->actingAs($this->admin())
            ->patch(route('admin.callback.contacted', [$cb2->id, 'rentang' => '30']))
            ->assertRedirect(route('admin.callback.index', ['rentang' => '30']));
    }
}

<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\TelegramGrup;
use App\Models\User;
use App\Services\Telegram;
use App\Support\PesanCallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Notifikasi permintaan callback lewat grup Telegram.
 *
 * Yang dijaga di sini bukan "pesannya terkirim", melainkan enam hal yang
 * masing-masing bisa merusak fitur ini tanpa terlihat rusak:
 *
 *   1. Telegram yang gagal TIDAK BOLEH menggagalkan formulir callback-nya.
 *      Yang hilang kalau ini jebol bukan notifikasi, melainkan calon mahasiswa.
 *   2. Webhook-nya terbuka untuk umum. Tanpa pemeriksaan rahasia, siapa pun
 *      bisa menandai seluruh antrean sebagai sudah dihubungi.
 *   3. Botnya publik dan username-nya mudah ditebak. Grup yang baru
 *      menambahkannya tidak boleh langsung menerima apa pun — kalau boleh,
 *      satu orang asing cukup menambahkan botnya lalu mengetik /belum untuk
 *      membaca nama dan nomor telepon seluruh prospek.
 *   4. Hanya satu grup yang boleh aktif, dan aturannya ditegakkan kodenya —
 *      bukan diserahkan pada Super Admin yang ingat memeriksa.
 *   5. Penekanan tombol harus memperbarui kartunya, atau orang kedua di grup
 *      menghubungi orang yang sama.
 *   6. Pembebasan CSRF webhook harus BENAR-BENAR berlaku. Laravel melewati
 *      pemeriksaan CSRF selama pengujian, jadi ini satu-satunya tempat
 *      kegagalannya bisa ketahuan.
 */
class NotifikasiTelegramTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '123456:token-uji';

    /** Chat id grup di Telegram selalu negatif dan panjang. */
    private const GRUP = '-1001234567890';

    private const GRUP_LAIN = '-1009876543210';

    protected function setUp(): void
    {
        parent::setUp();

        config(['telegram.token' => self::TOKEN, 'telegram.aktif' => true]);
    }

    /** Jawaban "ok" seperti yang dikirim Bot API. */
    private function palsukanTelegram(int $messageId = 555): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => $messageId],
            ]),
        ]);
    }

    /** Grup yang sudah disetujui Super Admin. */
    private function grupAktif(array $ganti = []): TelegramGrup
    {
        return TelegramGrup::create(array_merge([
            'chat_id' => self::GRUP,
            'judul' => 'Tim Prospek UNSIA',
            'aktif' => true,
        ], $ganti));
    }

    /** Grup yang sudah menambahkan bot tetapi belum disetujui. */
    private function grupMenunggu(array $ganti = []): TelegramGrup
    {
        return TelegramGrup::create(array_merge([
            'chat_id' => self::GRUP_LAIN,
            'judul' => 'Grup Belum Disetujui',
            'aktif' => false,
        ], $ganti));
    }

    private function permintaan(array $ganti = []): CallbackRequest
    {
        return CallbackRequest::create(array_merge([
            'nama' => 'Budi Santoso',
            'kontak' => '081333331686',
            'waktu_hubungi' => 'Siang (11.00-14.00)',
            'status' => 'pending',
        ], $ganti));
    }

    /** Pembaruan dari Telegram, lengkap dengan header rahasianya. */
    private function kirimWebhook(array $update, ?string $rahasia = null)
    {
        $rahasia ??= app(Telegram::class)->rahasiaWebhook();

        return $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $rahasia])
            ->postJson(route('telegram.webhook'), $update);
    }

    private function tombolDitekan(string $data, string $chatId = self::GRUP, int $messageId = 555): array
    {
        return [
            'callback_query' => [
                'id' => 'q1',
                'data' => $data,
                'from' => ['id' => 42],
                'message' => [
                    'message_id' => $messageId,
                    'chat' => ['id' => (int) $chatId, 'type' => 'supergroup'],
                ],
            ],
        ];
    }

    private function pesanGrup(string $teks, string $chatId = self::GRUP): array
    {
        return [
            'message' => [
                'message_id' => 1,
                'chat' => ['id' => (int) $chatId, 'type' => 'supergroup', 'title' => 'Tim Prospek UNSIA'],
                'from' => ['id' => 42, 'first_name' => 'Pengelola'],
                'text' => $teks,
            ],
        ];
    }

    private function pesanPribadi(string $teks, string $chatId = '777'): array
    {
        return [
            'message' => [
                'message_id' => 1,
                'chat' => ['id' => (int) $chatId, 'type' => 'private'],
                'from' => ['id' => (int) $chatId, 'first_name' => 'Orang Asing'],
                'text' => $teks,
            ],
        ];
    }

    /**
     * Pembaruan status keanggotaan bot — dikirim Telegram saat bot ditambahkan
     * ke atau dikeluarkan dari sebuah chat.
     */
    private function keanggotaan(
        string $status,
        string $chatId = self::GRUP,
        string $jenis = 'supergroup',
        ?string $judul = 'Tim Prospek UNSIA',
    ): array {
        return [
            'my_chat_member' => [
                'chat' => array_filter([
                    'id' => (int) $chatId,
                    'type' => $jenis,
                    'title' => $judul,
                ], fn ($n) => $n !== null),
                'from' => ['id' => 42, 'first_name' => 'Pengelola'],
                'new_chat_member' => ['status' => $status, 'user' => ['id' => 99, 'is_bot' => true]],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Pengiriman saat ada permintaan baru
    |--------------------------------------------------------------------------
    */

    public function test_permintaan_baru_dikirim_ke_grup_aktif(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $callback = $this->permintaan();

        Http::assertSent(function ($request) use ($callback) {
            return str_contains($request->url(), '/sendMessage')
                && $request['chat_id'] === self::GRUP
                && str_contains($request['text'], 'Budi Santoso')
                && str_contains($request['text'], $callback->kontak);
        });
    }

    /**
     * Grup yang belum disetujui TIDAK dikirimi apa pun.
     *
     * Ini inti penjagaannya: baris yang tercatat tetapi belum disetujui harus
     * sama saja dengan tidak ada.
     */
    public function test_grup_yang_belum_disetujui_tidak_dikirimi(): void
    {
        Http::fake();
        $this->grupMenunggu();

        $this->permintaan();

        Http::assertNothingSent();
    }

    public function test_tanpa_grup_sama_sekali_tidak_ada_permintaan_keluar(): void
    {
        Http::fake();

        $this->permintaan();

        Http::assertNothingSent();
    }

    public function test_tanpa_token_tidak_ada_permintaan_keluar(): void
    {
        Http::fake();
        config(['telegram.token' => null]);
        $this->grupAktif();

        $this->permintaan();

        Http::assertNothingSent();
    }

    public function test_saklar_mati_menghentikan_pengiriman_tanpa_menghapus_grup(): void
    {
        Http::fake();
        config(['telegram.aktif' => false]);
        $this->grupAktif();

        $this->permintaan();

        Http::assertNothingSent();
        $this->assertDatabaseCount('telegram_grup', 1);
    }

    /**
     * Inilah jaminan yang paling penting di berkas ini.
     *
     * Pengirimannya menumpang pada permintaan HTTP pengunjung. Kalau kegagalan
     * Telegram bisa melempar ke atas, yang dilihat calon mahasiswa adalah
     * halaman galat — padahal datanya sudah tersimpan dan ia justru akan
     * mengira permintaannya tidak masuk.
     */
    public function test_telegram_mati_tidak_menggagalkan_penyimpanan(): void
    {
        Http::fake(['api.telegram.org/*' => Http::failedConnection()]);
        $this->grupAktif();

        $callback = $this->permintaan();

        $this->assertDatabaseHas('callback_requests', ['id' => $callback->id]);
    }

    public function test_telegram_menolak_tidak_menggagalkan_penyimpanan(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => false,
                'description' => 'Forbidden: bot was kicked from the group chat',
            ], 403),
        ]);
        $this->grupAktif();

        $callback = $this->permintaan();

        $this->assertDatabaseHas('callback_requests', ['id' => $callback->id]);

        // Kegagalannya tercatat, supaya terlihat di panel bahwa botnya sudah
        // tidak ada di grup itu — Telegram tidak memberi tahu dengan cara lain.
        $this->assertNotNull(TelegramGrup::first()->galat_terakhir);
    }

    public function test_formulir_minta_dihubungi_tetap_berhasil_saat_telegram_mati(): void
    {
        Http::fake(['api.telegram.org/*' => Http::failedConnection()]);
        $this->grupAktif();

        $this->from(route('minta-dihubungi'))
            ->post(route('minta-dihubungi.store'), [
                'nama' => 'Siti Aminah',
                'telepon' => '081233334444',
                'email' => 'siti@contoh.id',
                'waktu_hubungi' => config('kontak.rentang_waktu')[0],
            ])
            ->assertRedirect(route('minta-dihubungi'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('callback_requests', ['nama' => 'Siti Aminah']);
    }

    public function test_salinan_pesan_dicatat_untuk_bisa_diperbarui(): void
    {
        $this->palsukanTelegram(777);
        $this->grupAktif();

        $callback = $this->permintaan();

        $this->assertDatabaseHas('telegram_pesan_callback', [
            'callback_request_id' => $callback->id,
            'chat_id' => self::GRUP,
            'message_id' => 777,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Penjagaan webhook
    |--------------------------------------------------------------------------
    */

    public function test_webhook_menolak_rahasia_yang_salah(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan();

        $this->kirimWebhook(
            $this->tombolDitekan(PesanCallback::data('done', $callback->id)),
            'rahasia-karangan'
        )->assertForbidden();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    public function test_webhook_menolak_permintaan_tanpa_header_rahasia(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan();

        $this->postJson(route('telegram.webhook'),
            $this->tombolDitekan(PesanCallback::data('done', $callback->id))
        )->assertForbidden();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    /**
     * Webhook harus BENAR-BENAR bebas dari pemeriksaan CSRF.
     *
     * Ini tidak bisa diuji lewat permintaan biasa: Laravel melewati pemeriksaan
     * CSRF selama pengujian, jadi seluruh tes di berkas ini tetap hijau
     * sekalipun pembebasannya tidak berlaku sama sekali — dan memang itulah yang
     * pernah terjadi. Pembebasan versi pertama memakai
     * withoutMiddleware(ValidateCsrfToken::class), padahal grup `web` memuat
     * PreventRequestForgery. Nama kelas yang tidak cocok membuatnya diam-diam
     * tidak berbuat apa-apa, dan Telegram menerima 419 pada setiap pembaruan
     * tanpa ada yang terlihat salah di kodenya.
     *
     * Karena itu yang diperiksa di sini adalah PENGATURANNYA, bukan responsnya.
     */
    public function test_webhook_dibebaskan_dari_csrf(): void
    {
        $dikecualikan = app(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->getExcludedPaths();

        $this->assertContains('telegram/webhook', $dikecualikan);
    }

    /**
     * Alamat api/ TIDAK ikut dibebaskan.
     *
     * Grup itu dulu ditulis "API (no CSRF)" dengan pengecualian yang ternyata
     * tidak pernah berlaku, sehingga ketiganya berjalan dengan CSRF menyala
     * selama ini — pemanggilnya peramban yang mengirim token dari meta tag.
     * Membebaskannya sekarang akan MENCABUT perlindungan yang sudah ada:
     * api/upload-image bisa dipakai situs lain untuk mengunggah berkas atas
     * nama admin yang sedang masuk.
     */
    public function test_alamat_api_tetap_diperiksa_csrf(): void
    {
        $dikecualikan = app(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
            ->getExcludedPaths();

        foreach (['api/callback', 'api/upload-image', 'api/*'] as $alamat) {
            $this->assertNotContains($alamat, $dikecualikan);
        }
    }

    /**
     * Rahasia webhook tidak boleh berupa APP_KEY apa adanya.
     *
     * Rahasia ini dikirim ke Telegram lewat setWebhook dan ikut tersimpan di
     * sana. Memakai APP_KEY langsung berarti menitipkan kunci enkripsi seluruh
     * aplikasi — yang juga melindungi nomor WhatsApp prospek dan nomor rekening
     * cashback — ke pihak ketiga.
     */
    public function test_rahasia_webhook_bukan_app_key_apa_adanya(): void
    {
        $rahasia = app(Telegram::class)->rahasiaWebhook();

        $this->assertNotSame(config('app.key'), $rahasia);
        $this->assertStringNotContainsString(
            str_replace('base64:', '', (string) config('app.key')),
            $rahasia
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Bot ditambahkan ke grup
    |--------------------------------------------------------------------------
    */

    public function test_bot_ditambahkan_ke_grup_tercatat_sebagai_menunggu(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->keanggotaan('member'))->assertOk();

        $this->assertDatabaseHas('telegram_grup', [
            'chat_id' => self::GRUP,
            'judul' => 'Tim Prospek UNSIA',
            'aktif' => false,
        ]);
    }

    /**
     * Grup baru TIDAK PERNAH langsung aktif.
     *
     * Botnya publik dan username-nya mudah ditebak. Kalau grup yang baru
     * menambahkan langsung aktif, satu orang asing cukup menambahkan botnya
     * lalu mengetik /belum untuk membaca nama dan nomor seluruh prospek.
     */
    public function test_grup_baru_tidak_langsung_menerima_apa_pun(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->keanggotaan('member'))->assertOk();

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

        $this->permintaan(['nama' => 'Nama Rahasia']);

        Http::assertNotSent(fn ($request) => str_contains((string) ($request['text'] ?? ''), 'Nama Rahasia'));
    }

    /** Bot yang ditambahkan sebagai admin sama saja dengan sebagai anggota. */
    public function test_bot_ditambahkan_sebagai_admin_juga_tercatat(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->keanggotaan('administrator'))->assertOk();

        $this->assertDatabaseCount('telegram_grup', 1);
    }

    /**
     * Grup kedua ditolak dan botnya keluar sendiri.
     *
     * Penolakannya dikerjakan kodenya, bukan diserahkan pada Super Admin yang
     * mungkin lupa memeriksa daftar yang menunggu.
     */
    public function test_grup_kedua_ditolak_dan_bot_keluar(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->keanggotaan('member', self::GRUP_LAIN, 'supergroup', 'Grup Asing'))
            ->assertOk();

        $this->assertDatabaseMissing('telegram_grup', ['chat_id' => self::GRUP_LAIN]);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/leaveChat')
            && $request['chat_id'] === self::GRUP_LAIN);
    }

    /**
     * Bot yang dikeluarkan lalu ditambahkan lagi tidak kehilangan
     * persetujuannya. Memaksa Super Admin menyetujui ulang tiap kali ada yang
     * tidak sengaja mengeluarkan botnya hanya membuat fiturnya merepotkan.
     */
    public function test_grup_yang_sama_ditambahkan_ulang_tetap_aktif(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->keanggotaan('member'))->assertOk();

        $this->assertTrue(TelegramGrup::first()->aktif);
        $this->assertDatabaseCount('telegram_grup', 1);
    }

    public function test_bot_dikeluarkan_dari_grup_menghapus_barisnya(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->keanggotaan('kicked'))->assertOk();

        $this->assertDatabaseCount('telegram_grup', 0);
    }

    public function test_bot_keluar_sendiri_juga_menghapus_barisnya(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->keanggotaan('left'))->assertOk();

        $this->assertDatabaseCount('telegram_grup', 0);
    }

    /**
     * Chat pribadi ikut mengirim my_chat_member saat orangnya memblokir atau
     * membuka blokir bot. Tidak boleh tercatat sebagai grup.
     */
    public function test_chat_pribadi_tidak_tercatat_sebagai_grup(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->keanggotaan('member', '777', 'private', null))->assertOk();

        $this->assertDatabaseCount('telegram_grup', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Tombol
    |--------------------------------------------------------------------------
    */

    public function test_tombol_sudah_dihubungi_menandai_di_basis_data(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan();

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id)))
            ->assertOk();

        $this->assertSame('contacted', $callback->fresh()->status);
    }

    public function test_tombol_wa_tidak_ada_menandai_status_tersendiri(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan();

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('nowa', $callback->id)))
            ->assertOk();

        $this->assertSame('wa_not_found', $callback->fresh()->status);
    }

    public function test_tombol_batalkan_mengembalikan_ke_pending(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan(['status' => 'contacted']);

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('undo', $callback->id)))
            ->assertOk();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    public function test_tombol_dari_grup_asing_ditolak(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan();

        $this->kirimWebhook(
            $this->tombolDitekan(PesanCallback::data('done', $callback->id), self::GRUP_LAIN)
        )->assertOk();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    public function test_tombol_dari_grup_yang_belum_disetujui_ditolak(): void
    {
        $this->palsukanTelegram();
        $this->grupMenunggu();
        $callback = $this->permintaan();

        $this->kirimWebhook(
            $this->tombolDitekan(PesanCallback::data('done', $callback->id), self::GRUP_LAIN)
        )->assertOk();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    /**
     * Penekanan tombol menyunting kartunya.
     *
     * Tanpa ini, kartu yang sudah ditandai tetap memperlihatkan tombol "Sudah
     * dihubungi" yang seakan masih perlu ditekan — dan orang kedua di grup
     * menghubungi orang yang sama.
     */
    public function test_penekanan_tombol_menyunting_kartunya(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $callback = $this->permintaan();

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id)))
            ->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/editMessageText')
            && $request['chat_id'] === self::GRUP);
    }

    public function test_tombol_yang_ditekan_dua_kali_tidak_menimpa_diam_diam(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan(['status' => 'contacted']);

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id)))
            ->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/answerCallbackQuery')
            && str_contains((string) $request['text'], 'Sudah ditandai sebelumnya'));
    }

    public function test_permintaan_yang_sudah_dihapus_dijawab_bukan_digagalkan(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', 98765)))
            ->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/answerCallbackQuery'));
    }

    /** callback_data datang dari luar dan bisa dikarang. */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataKarangan')]
    public function test_callback_data_karangan_ditolak(string $data): void
    {
        $this->assertNull(PesanCallback::bacaData($data));
    }

    public static function dataKarangan(): array
    {
        return [
            'tanpa awalan' => ['done:1'],
            'aksi asing' => ['cb:hapus:1'],
            'id bukan angka' => ['cb:done:satu'],
            'id kosong' => ['cb:done:'],
            'suntikan' => ["cb:done:1' OR '1'='1"],
            'kosong' => [''],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Perintah
    |--------------------------------------------------------------------------
    */

    public function test_belum_dari_grup_yang_belum_disetujui_tidak_membocorkan_data(): void
    {
        $this->palsukanTelegram();
        $this->grupMenunggu();
        $this->permintaan(['nama' => 'Nama Rahasia']);

        $this->kirimWebhook($this->pesanGrup('/belum', self::GRUP_LAIN))->assertOk();

        Http::assertNotSent(fn ($request) => str_contains((string) ($request['text'] ?? ''), 'Nama Rahasia'));
    }

    public function test_belum_dari_grup_asing_tidak_membocorkan_data(): void
    {
        $this->palsukanTelegram();
        $this->permintaan(['nama' => 'Nama Rahasia']);

        $this->kirimWebhook($this->pesanGrup('/belum', self::GRUP_LAIN))->assertOk();

        Http::assertNotSent(fn ($request) => str_contains((string) ($request['text'] ?? ''), 'Nama Rahasia'));
    }

    public function test_belum_mengirim_jumlah_dan_daftarnya(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $this->permintaan(['nama' => 'Orang Pertama']);
        $this->permintaan(['nama' => 'Orang Kedua', 'kontak' => '081999998888']);
        $this->permintaan(['nama' => 'Sudah Beres', 'kontak' => '081777776666', 'status' => 'contacted']);

        // Pemalsuan diulang supaya catatan permintaan keluar bersih. Ketiga
        // baris di atas masing-masing sudah memicu notifikasi "permintaan
        // baru" — termasuk yang berstatus contacted — jadi tanpa ini yang
        // diperiksa di bawah bercampur dengan pengiriman itu.
        $this->palsukanTelegram();

        $this->kirimWebhook($this->pesanGrup('/belum'))->assertOk();

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Belum ditindaklanjuti: 2'));

        foreach (['Orang Pertama', 'Orang Kedua'] as $nama) {
            Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''), $nama));
        }

        Http::assertNotSent(fn ($request) => str_contains((string) ($request['text'] ?? ''), 'Sudah Beres'));
    }

    public function test_belum_dipotong_pada_batasnya(): void
    {
        $this->palsukanTelegram();
        config(['telegram.maks_daftar' => 2]);
        $this->grupAktif();

        for ($i = 1; $i <= 4; $i++) {
            $this->permintaan(['nama' => 'Antrean '.$i, 'kontak' => '08100000000'.$i]);
        }

        $this->palsukanTelegram();

        $this->kirimWebhook($this->pesanGrup('/belum'))->assertOk();

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Belum ditindaklanjuti: 4'));
        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Sisanya 2 lagi'));
    }

    /** Perintah di grup bisa ditulis "/belum@NamaBot". */
    public function test_perintah_bergaya_grup_tetap_dikenali(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->pesanGrup('/belum@UnsiaStoryBot'))->assertOk();

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Tidak ada yang menunggu'));
    }

    public function test_status_menyebut_grup_sudah_disetujui(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();

        $this->kirimWebhook($this->pesanGrup('/status'))->assertOk();

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Grup ini aktif'));
    }

    /**
     * Chat pribadi tidak dilayani, dan tidak bisa dipakai mendaftar.
     *
     * Bot ini hanya bekerja di grup yang disetujui.
     */
    public function test_chat_pribadi_tidak_bisa_mendaftar(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->pesanPribadi('/start'))->assertOk();

        $this->assertDatabaseCount('telegram_grup', 0);

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'hanya bekerja di dalam grup'));
    }

    public function test_chat_pribadi_tidak_dijawab_untuk_perintah_lain(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->pesanPribadi('/belum'))->assertOk();

        Http::assertNothingSent();
    }

    /**
     * Grup yang belum disetujui tidak disahuti tiap ada pesan asing lewat.
     *
     * Bot yang menyahut setiap kalimat di grup orang lain hanya mengganggu, dan
     * grup itu sudah diberi tahu statusnya saat botnya ditambahkan.
     */
    public function test_obrolan_biasa_di_grup_belum_disetujui_tidak_dijawab(): void
    {
        $this->palsukanTelegram();
        $this->grupMenunggu();

        $this->kirimWebhook($this->pesanGrup('halo semua', self::GRUP_LAIN))->assertOk();

        Http::assertNothingSent();
    }

    /*
    |--------------------------------------------------------------------------
    | 6. Bentuk pesan
    |--------------------------------------------------------------------------
    */

    /**
     * Pesannya dikirim dengan parse_mode HTML.
     *
     * Nama yang memuat tanda < membuat Telegram menolak SELURUH pesannya, jadi
     * notifikasinya hilang tanpa jejak di layar siapa pun.
     */
    public function test_nama_dengan_aksara_html_tidak_merusak_pesan(): void
    {
        $callback = $this->permintaan(['nama' => 'Budi <script>alert(1)</script>']);

        $teks = PesanCallback::teks($callback);

        $this->assertStringNotContainsString('<script>', $teks);
        $this->assertStringContainsString('&lt;script&gt;', $teks);
    }

    public function test_tombol_pending_berbeda_dari_tombol_yang_sudah_ditandai(): void
    {
        $pending = PesanCallback::tombol($this->permintaan());
        $selesai = PesanCallback::tombol($this->permintaan([
            'kontak' => '081999997777', 'status' => 'contacted',
        ]));

        $datarPending = json_encode($pending);
        $datarSelesai = json_encode($selesai);

        $this->assertStringContainsString('Sudah dihubungi', $datarPending);
        $this->assertStringNotContainsString('Sudah dihubungi', $datarSelesai);
        $this->assertStringContainsString('Batalkan', $datarSelesai);
    }

    /**
     * Kolom kontak bisa berisi email, bukan nomor — formulir beranda dulu
     * menerima keduanya di satu isian. Tombol url dengan alamat tidak sah
     * membuat Telegram menolak seluruh pesannya.
     */
    public function test_kontak_berupa_email_tidak_menghasilkan_tombol_whatsapp(): void
    {
        $tombol = PesanCallback::tombol($this->permintaan(['kontak' => 'budi@contoh.id']));

        $this->assertStringNotContainsString('wa.me', json_encode($tombol));
    }

    /*
    |--------------------------------------------------------------------------
    | 7. Halaman panel
    |--------------------------------------------------------------------------
    */

    public function test_halaman_panel_khusus_superadmin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.telegram.index'))->assertRedirect();
    }

    public function test_superadmin_bisa_menyetujui_grup(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $super = User::factory()->create(['role' => 'superadmin']);
        $grup = $this->grupMenunggu();

        $this->actingAs($super)
            ->patch(route('admin.telegram.setujui', $grup))
            ->assertRedirect();

        $this->assertTrue($grup->fresh()->aktif);
    }

    public function test_admin_biasa_tidak_bisa_menyetujui_grup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $grup = $this->grupMenunggu();

        $this->actingAs($admin)
            ->patch(route('admin.telegram.setujui', $grup))
            ->assertRedirect();

        $this->assertFalse($grup->fresh()->aktif);
    }

    /**
     * Menyetujui grup kedua menonaktifkan yang pertama.
     *
     * Aturannya ditegakkan modelnya, bukan pemanggilnya — aturan "hanya satu
     * yang aktif" yang bergantung pada pemanggil yang ingat menegakkannya akan
     * bertahan persis sampai ada jalur kedua yang menyetujui grup.
     */
    public function test_menyetujui_grup_kedua_menonaktifkan_yang_pertama(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $super = User::factory()->create(['role' => 'superadmin']);
        $lama = $this->grupAktif();
        $baru = $this->grupMenunggu();

        $this->actingAs($super)->patch(route('admin.telegram.setujui', $baru))->assertRedirect();

        $this->assertFalse($lama->fresh()->aktif);
        $this->assertTrue($baru->fresh()->aktif);
        $this->assertSame(1, TelegramGrup::query()->where('aktif', true)->count());
    }

    public function test_superadmin_bisa_mencabut_grup(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);
        $grup = $this->grupAktif();

        $this->actingAs($super)
            ->delete(route('admin.telegram.hapus', $grup))
            ->assertRedirect();

        $this->assertDatabaseCount('telegram_grup', 0);
    }

    public function test_panel_menampilkan_grup_yang_menunggu(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $super = User::factory()->create(['role' => 'superadmin']);
        $this->grupMenunggu(['judul' => 'Grup Tim Marketing']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan')
            ->assertSee('Grup Tim Marketing');
    }

    /**
     * Tanpa token, tidak boleh ada satu pun baris hijau yang menenangkan.
     *
     * Sebelumnya halaman ini menulis "Pengiriman menyala" dengan centang hijau
     * tepat di bawah "Token bot belum diisi", dan baris webhook-nya menambahkan
     * "Notifikasi tetap terkirim" — padahal tidak ada apa pun yang terkirim.
     * Kalimat menenangkan di tengah keadaan yang belum jalan membuat orang
     * berhenti mencari sebabnya.
     */
    public function test_panel_tidak_menenangkan_saat_token_belum_diisi(): void
    {
        config(['telegram.token' => null]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('Token bot belum diisi')
            ->assertDontSee('<strong>Pengiriman menyala.</strong>', false)
            ->assertDontSee('Notifikasi tetap terkirim');
    }

    /**
     * Token ada tetapi Telegram tidak menjawab.
     *
     * Dulu halaman ini tetap menulis "Token bot terpasang" dengan centang hijau,
     * padahal tidak ada satu pun notifikasi yang bisa keluar. Yang ditampilkan
     * harus kesiapan sebenarnya, bukan kesiapan berkas .env.
     */
    public function test_panel_memperingatkan_saat_telegram_tidak_menjawab(): void
    {
        Http::fake(['api.telegram.org/*' => Http::failedConnection()]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('Tidak bisa menghubungi Telegram')
            ->assertSee('tidak ada notifikasi', false);
    }

    /** Alamat webhook yang menunjuk situs lain harus terlihat sebagai masalah. */
    public function test_panel_memperingatkan_webhook_yang_menunjuk_alamat_lain(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            'url' => 'https://situs-lain.contoh/telegram/webhook',
        ]])]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('menunjuk alamat lain');
    }

    /**
     * Panel memperingatkan bahwa seluruh anggota grup dapat akses penuh.
     *
     * Itu konsekuensi yang paling mudah terlewat saat memilih grup: haknya
     * berpindah dari per-orang menjadi keanggotaan grup, dan daftar anggota
     * grup tidak diatur dari panel ini.
     */
    public function test_panel_menyebut_konsekuensi_keanggotaan_grup(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('Semua anggota grup dapat akses penuh');
    }

    public function test_tabel_grup_menolak_chat_id_ganda(): void
    {
        $this->grupAktif();

        $this->expectException(\Illuminate\Database\QueryException::class);

        $this->grupAktif();
    }

    /**
     * Salinan pesan ikut terhapus bersama permintaannya.
     *
     * Baris yang menunjuk permintaan yang sudah tidak ada hanya akan membuat
     * penyuntingan gagal berulang kali tanpa ada yang bisa memperbaikinya.
     */
    public function test_menghapus_permintaan_ikut_menghapus_catatan_pesannya(): void
    {
        $this->palsukanTelegram();
        $this->grupAktif();
        $callback = $this->permintaan();

        $this->assertDatabaseCount('telegram_pesan_callback', 1);

        $callback->delete();

        $this->assertDatabaseCount('telegram_pesan_callback', 0);
    }
}

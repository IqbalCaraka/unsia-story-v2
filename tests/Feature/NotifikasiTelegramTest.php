<?php

namespace Tests\Feature;

use App\Models\CallbackRequest;
use App\Models\TelegramPenerima;
use App\Models\User;
use App\Services\Telegram;
use App\Support\PesanCallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Notifikasi permintaan callback lewat Telegram.
 *
 * Yang dijaga di sini bukan "pesannya terkirim", melainkan lima hal yang
 * masing-masing bisa merusak fitur ini tanpa terlihat rusak:
 *
 *   1. Telegram yang gagal TIDAK BOLEH menggagalkan formulir callback-nya.
 *      Yang hilang kalau ini jebol bukan notifikasi, melainkan calon mahasiswa.
 *   2. Webhook-nya terbuka untuk umum. Tanpa pemeriksaan rahasia, siapa pun
 *      bisa menandai seluruh antrean sebagai sudah dihubungi.
 *   3. Chat asing tidak boleh bisa membaca daftar prospek lewat /belum.
 *   4. Penekanan tombol di satu ponsel harus memperbarui salinan di ponsel lain,
 *      atau dua orang akan menghubungi orang yang sama.
 *   5. Penonaktifan dari panel tidak boleh bisa dibatalkan sendiri oleh yang
 *      dinonaktifkan.
 */
class NotifikasiTelegramTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '123456:token-uji';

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

    /** Penerima yang nomornya sudah didaftarkan DAN sudah dikonfirmasi. */
    private function penerima(array $ganti = []): TelegramPenerima
    {
        return TelegramPenerima::create(array_merge([
            'nomor' => '6281100000001',
            'chat_id' => '111',
            'nama' => 'Pengelola Satu',
            'aktif' => true,
        ], $ganti));
    }

    /** Nomor yang baru didaftarkan Super Admin, belum dikonfirmasi pemiliknya. */
    private function menunggu(array $ganti = []): TelegramPenerima
    {
        return TelegramPenerima::create(array_merge([
            'nomor' => '6281200000002',
            'chat_id' => null,
            'nama' => 'Belum Konfirmasi',
            'aktif' => true,
        ], $ganti));
    }

    /**
     * Pesan berisi kartu kontak, seperti yang dikirim tombol "Bagikan nomor".
     *
     * $pemilik sengaja bisa dibedakan dari $chatId: itulah bentuk serangan yang
     * harus ditolak — kartu kontak orang lain yang diteruskan dari buku alamat.
     */
    private function kontakDibagikan(string $nomor, string $chatId, ?string $pemilik = null): array
    {
        return [
            'message' => [
                'message_id' => 2,
                'chat' => ['id' => (int) $chatId],
                'from' => ['id' => (int) $chatId, 'first_name' => 'Pengelola', 'username' => 'pengelola'],
                'contact' => array_filter([
                    'phone_number' => $nomor,
                    'first_name' => 'Pengelola',
                    'user_id' => $pemilik === null ? (int) $chatId : ($pemilik === '' ? null : (int) $pemilik),
                ], fn ($n) => $n !== null),
            ],
        ];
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

    private function tombolDitekan(string $data, string $chatId = '111', int $messageId = 555): array
    {
        return [
            'callback_query' => [
                'id' => 'q1',
                'data' => $data,
                'from' => ['id' => (int) $chatId],
                'message' => ['message_id' => $messageId, 'chat' => ['id' => (int) $chatId]],
            ],
        ];
    }

    private function pesanMasuk(string $teks, string $chatId = '111'): array
    {
        return [
            'message' => [
                'message_id' => 1,
                'chat' => ['id' => (int) $chatId],
                'from' => ['id' => (int) $chatId, 'first_name' => 'Pengelola', 'username' => 'pengelola'],
                'text' => $teks,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Pengiriman saat ada permintaan baru
    |--------------------------------------------------------------------------
    */

    public function test_permintaan_baru_dikirim_ke_penerima_aktif(): void
    {
        $this->palsukanTelegram();
        $this->penerima();

        $callback = $this->permintaan();

        Http::assertSent(function ($request) use ($callback) {
            return str_contains($request->url(), '/sendMessage')
                && $request['chat_id'] === '111'
                && str_contains($request['text'], 'Budi Santoso')
                && str_contains($request['text'], $callback->kontak);
        });
    }

    public function test_penerima_nonaktif_tidak_dikirimi(): void
    {
        $this->palsukanTelegram();
        $this->penerima(['chat_id' => '222', 'aktif' => false]);

        $this->permintaan();

        Http::assertNothingSent();
    }

    /**
     * Nomor yang sudah didaftarkan tetapi belum dikonfirmasi TIDAK dikirimi.
     *
     * Tidak ada chat id untuk dikirimi, jadi percobaan pengiriman hanya akan
     * ditolak Telegram — dan kegagalannya tercatat sebagai seakan penerimanya
     * memblokir bot, yang menyesatkan saat menelusuri kenapa notifikasi tidak
     * sampai.
     */
    public function test_nomor_yang_belum_dikonfirmasi_tidak_dikirimi(): void
    {
        Http::fake();
        $this->menunggu();

        $this->permintaan();

        Http::assertNothingSent();
    }

    public function test_tanpa_token_tidak_ada_permintaan_keluar(): void
    {
        Http::fake();
        config(['telegram.token' => null]);
        $this->penerima();

        $this->permintaan();

        Http::assertNothingSent();
    }

    public function test_saklar_mati_menghentikan_pengiriman_tanpa_menghapus_penerima(): void
    {
        Http::fake();
        config(['telegram.aktif' => false]);
        $this->penerima();

        $this->permintaan();

        Http::assertNothingSent();
        $this->assertDatabaseCount('telegram_penerima', 1);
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
        Http::fake([
            'api.telegram.org/*' => Http::failedConnection(),
        ]);
        $this->penerima();

        $callback = $this->permintaan();

        $this->assertDatabaseHas('callback_requests', ['id' => $callback->id]);
    }

    public function test_telegram_menolak_tidak_menggagalkan_penyimpanan(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => false,
                'description' => 'Forbidden: bot was blocked by the user',
            ], 403),
        ]);
        $this->penerima();

        $callback = $this->permintaan();

        $this->assertDatabaseHas('callback_requests', ['id' => $callback->id]);

        // Kegagalannya tercatat, supaya terlihat di panel bahwa chat itu
        // memblokir botnya — Telegram tidak memberi tahu dengan cara lain.
        $this->assertNotNull(TelegramPenerima::first()->galat_terakhir);
    }

    public function test_formulir_minta_dihubungi_tetap_berhasil_saat_telegram_mati(): void
    {
        Http::fake(['api.telegram.org/*' => Http::failedConnection()]);
        $this->penerima();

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
        $this->penerima();

        $callback = $this->permintaan();

        $this->assertDatabaseHas('telegram_pesan_callback', [
            'callback_request_id' => $callback->id,
            'chat_id' => '111',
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
        $this->penerima();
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
        $this->penerima();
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
     * terjadi. Pembebasan versi pertama memakai
     * withoutMiddleware(ValidateCsrfToken::class), padahal grup `web` memuat
     * PreventRequestForgery. Nama kelas yang tidak cocok membuatnya diam-diam
     * tidak berbuat apa-apa, dan Telegram menerima 419 pada setiap tombol yang
     * ditekan tanpa ada yang terlihat salah di kodenya.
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
    | 3. Tombol
    |--------------------------------------------------------------------------
    */

    public function test_tombol_sudah_dihubungi_menandai_di_basis_data(): void
    {
        $this->palsukanTelegram();
        $this->penerima();
        $callback = $this->permintaan();

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id)))
            ->assertOk();

        $this->assertSame('contacted', $callback->fresh()->status);
    }

    public function test_tombol_wa_tidak_ada_menandai_status_tersendiri(): void
    {
        $this->palsukanTelegram();
        $this->penerima();
        $callback = $this->permintaan();

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('nowa', $callback->id)))
            ->assertOk();

        $this->assertSame('wa_not_found', $callback->fresh()->status);
    }

    public function test_tombol_batalkan_mengembalikan_ke_pending(): void
    {
        $this->palsukanTelegram();
        $this->penerima();
        $callback = $this->permintaan(['status' => 'contacted']);

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('undo', $callback->id)))
            ->assertOk();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    public function test_tombol_dari_chat_tidak_terdaftar_ditolak(): void
    {
        $this->palsukanTelegram();
        $callback = $this->permintaan();

        $this->kirimWebhook(
            $this->tombolDitekan(PesanCallback::data('done', $callback->id), '999')
        )->assertOk();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    public function test_tombol_dari_penerima_nonaktif_ditolak(): void
    {
        $this->palsukanTelegram();
        $this->penerima(['aktif' => false]);
        $callback = $this->permintaan();

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id)))
            ->assertOk();

        $this->assertSame('pending', $callback->fresh()->status);
    }

    /**
     * Penekanan di satu ponsel memperbarui salinan di SEMUA ponsel.
     *
     * Tanpa ini, penerima kedua masih melihat tombol "Sudah dihubungi" yang
     * seakan perlu ditekan, lalu menghubungi orang yang sama untuk kedua
     * kalinya.
     */
    public function test_penekanan_tombol_memperbarui_seluruh_salinan(): void
    {
        $this->palsukanTelegram();
        $this->penerima(['chat_id' => '111']);
        $this->penerima(['chat_id' => '222', 'nomor' => '6281100000002', 'nama' => 'Pengelola Dua']);

        $callback = $this->permintaan();

        $this->assertDatabaseCount('telegram_pesan_callback', 2);

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id), '111'))
            ->assertOk();

        foreach (['111', '222'] as $chat) {
            Http::assertSent(fn ($request) => str_contains($request->url(), '/editMessageText')
                && $request['chat_id'] === $chat);
        }
    }

    public function test_tombol_yang_ditekan_dua_kali_tidak_menimpa_diam_diam(): void
    {
        $this->palsukanTelegram();
        $this->penerima();
        $callback = $this->permintaan(['status' => 'contacted']);

        $this->kirimWebhook($this->tombolDitekan(PesanCallback::data('done', $callback->id)))
            ->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/answerCallbackQuery')
            && str_contains((string) $request['text'], 'Sudah ditandai sebelumnya'));
    }

    public function test_permintaan_yang_sudah_dihapus_dijawab_bukan_digagalkan(): void
    {
        $this->palsukanTelegram();
        $this->penerima();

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
    | 4. Konfirmasi nomor — daftar putih
    |--------------------------------------------------------------------------
    |
    | Inilah penggantinya kode pendaftaran bersama. Kode bersama berarti siapa
    | pun yang pernah melihatnya bisa mendaftarkan dirinya sendiri; daftar putih
    | berarti hanya nomor yang sudah dicatat Super Admin yang bisa masuk, dan
    | nomornya dibuktikan Telegram, bukan diketik orangnya.
    */

    public function test_nomor_yang_didaftarkan_bisa_dikonfirmasi_pemiliknya(): void
    {
        $this->palsukanTelegram();
        $this->menunggu(['nomor' => '6281200000002']);

        $this->kirimWebhook($this->kontakDibagikan('6281200000002', '333'))->assertOk();

        $this->assertDatabaseHas('telegram_penerima', [
            'nomor' => '6281200000002',
            'chat_id' => '333',
            'username' => 'pengelola',
            'aktif' => true,
        ]);
    }

    /** Telegram mengirim nomornya tanpa tanda baca; Super Admin mengetik pakai nol. */
    public function test_nomor_dicocokkan_pada_bentuk_bakunya(): void
    {
        $this->palsukanTelegram();
        $this->menunggu(['nomor' => '0812-0000-0002']);

        $this->kirimWebhook($this->kontakDibagikan('+62 812 0000 0002', '333'))->assertOk();

        $this->assertSame('333', TelegramPenerima::first()->chat_id);
    }

    public function test_nomor_yang_tidak_didaftarkan_ditolak(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->kontakDibagikan('6289999999999', '333'))->assertOk();

        $this->assertDatabaseCount('telegram_penerima', 0);

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'belum didaftarkan'));
    }

    /**
     * SERANGAN YANG PALING MUNGKIN, dan satu-satunya yang membatalkan seluruh
     * gunanya daftar putih.
     *
     * Telegram mengizinkan siapa pun meneruskan kartu kontak orang lain dari
     * buku alamatnya, dan kartu itu sampai lewat jalur yang sama persis dengan
     * tombol "Bagikan nomor saya". Tanpa pemeriksaan contact.user_id ===
     * from.id, siapa pun yang punya nomor pengelola di kontaknya bisa
     * meneruskannya lalu masuk sebagai dia.
     */
    public function test_kartu_kontak_orang_lain_ditolak(): void
    {
        $this->palsukanTelegram();
        $this->menunggu(['nomor' => '6281200000002']);

        // Nomornya benar dan ada di daftar putih, tetapi pengirimnya chat 777
        // sedangkan pemilik nomornya chat 333.
        $this->kirimWebhook($this->kontakDibagikan('6281200000002', '777', '333'))->assertOk();

        $this->assertNull(TelegramPenerima::first()->chat_id);

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'nomor orang lain'));

        RateLimiter::clear('telegram-konfirmasi:777');
    }

    /** Kartu kontak dari nomor yang belum pernah punya akun Telegram. */
    public function test_kartu_kontak_tanpa_pemilik_ditolak(): void
    {
        $this->palsukanTelegram();
        $this->menunggu(['nomor' => '6281200000002']);

        $this->kirimWebhook($this->kontakDibagikan('6281200000002', '777', ''))->assertOk();

        $this->assertNull(TelegramPenerima::first()->chat_id);

        RateLimiter::clear('telegram-konfirmasi:777');
    }

    public function test_nomor_yang_dinonaktifkan_tidak_bisa_dikonfirmasi(): void
    {
        $this->palsukanTelegram();
        $this->menunggu(['nomor' => '6281200000002', 'aktif' => false]);

        $this->kirimWebhook($this->kontakDibagikan('6281200000002', '333'))->assertOk();

        $this->assertNull(TelegramPenerima::first()->chat_id);

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'dinonaktifkan'));
    }

    /**
     * Ganti ponsel atau akun Telegram baru menghasilkan chat id baru dengan
     * nomor yang sama. Telegram sudah membuktikan bahwa ia pemilik nomornya,
     * jadi tidak ada alasan memaksa pengelola mendaftarkan ulang.
     */
    public function test_konfirmasi_ulang_memperbarui_chat_id(): void
    {
        $this->palsukanTelegram();
        $this->penerima(['nomor' => '6281100000001', 'chat_id' => '111']);

        $this->kirimWebhook($this->kontakDibagikan('6281100000001', '999'))->assertOk();

        $this->assertDatabaseCount('telegram_penerima', 1);
        $this->assertSame('999', TelegramPenerima::first()->chat_id);
    }

    public function test_percobaan_konfirmasi_yang_ditolak_dibatasi(): void
    {
        $this->palsukanTelegram();

        for ($i = 0; $i < 6; $i++) {
            $this->kirimWebhook($this->kontakDibagikan('62899999999'.$i, '444'))->assertOk();
        }

        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendMessage')
            && str_contains((string) $request['text'], 'Terlalu banyak percobaan'));

        RateLimiter::clear('telegram-konfirmasi:444');
    }

    /** /start memunculkan tombol bagikan nomor, bukan meminta kode. */
    public function test_start_dari_chat_asing_meminta_nomor(): void
    {
        $this->palsukanTelegram();

        $this->kirimWebhook($this->pesanMasuk('/start', '333'))->assertOk();

        Http::assertSent(function ($request) {
            $papan = $request['reply_markup']['keyboard'][0][0] ?? [];

            return str_contains($request->url(), '/sendMessage')
                && ($papan['request_contact'] ?? false) === true;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Perintah
    |--------------------------------------------------------------------------
    */

    public function test_belum_dari_chat_tidak_terdaftar_tidak_membocorkan_data(): void
    {
        $this->palsukanTelegram();
        $this->permintaan(['nama' => 'Nama Rahasia']);

        $this->kirimWebhook($this->pesanMasuk('/belum', '999'))->assertOk();

        Http::assertNotSent(fn ($request) => str_contains((string) ($request['text'] ?? ''), 'Nama Rahasia'));
    }

    public function test_belum_mengirim_jumlah_dan_daftarnya(): void
    {
        $this->palsukanTelegram();
        $this->penerima();
        $this->permintaan(['nama' => 'Orang Pertama']);
        $this->permintaan(['nama' => 'Orang Kedua', 'kontak' => '081999998888']);
        $this->permintaan(['nama' => 'Sudah Beres', 'kontak' => '081777776666', 'status' => 'contacted']);

        // Pemalsuan diulang supaya catatan permintaan keluar bersih. Ketiga
        // baris di atas masing-masing sudah memicu notifikasi "permintaan
        // baru" — termasuk yang berstatus contacted — jadi tanpa ini yang
        // diperiksa di bawah bercampur dengan pengiriman itu.
        $this->palsukanTelegram();

        $this->kirimWebhook($this->pesanMasuk('/belum'))->assertOk();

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
        $this->penerima();

        for ($i = 1; $i <= 4; $i++) {
            $this->permintaan(['nama' => 'Antrean '.$i, 'kontak' => '08100000000'.$i]);
        }

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

        $this->kirimWebhook($this->pesanMasuk('/belum'))->assertOk();

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Belum ditindaklanjuti: 4'));
        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Sisanya 2 lagi'));
    }

    public function test_stop_menonaktifkan_chat(): void
    {
        $this->palsukanTelegram();
        $this->penerima();

        $this->kirimWebhook($this->pesanMasuk('/stop'))->assertOk();

        $this->assertDatabaseHas('telegram_penerima', ['chat_id' => '111', 'aktif' => false]);
    }

    /** Perintah di grup datang sebagai "/belum@NamaBot". */
    public function test_perintah_bergaya_grup_tetap_dikenali(): void
    {
        $this->palsukanTelegram();
        $this->penerima();

        $this->kirimWebhook($this->pesanMasuk('/belum@UnsiaStoryBot'))->assertOk();

        Http::assertSent(fn ($request) => str_contains((string) ($request['text'] ?? ''),
            'Tidak ada yang menunggu'));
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

    public function test_superadmin_bisa_mendaftarkan_nomor(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)
            ->post(route('admin.telegram.tambah'), [
                'nama' => 'Pengelola Baru',
                'nomor' => '0812-3456-7890',
            ])
            ->assertRedirect();

        // Tersimpan dalam bentuk baku, bukan apa adanya — kalau tidak, ia tidak
        // akan pernah cocok dengan nomor yang dikirim Telegram.
        $this->assertDatabaseHas('telegram_penerima', [
            'nama' => 'Pengelola Baru',
            'nomor' => '6281234567890',
            'chat_id' => null,
        ]);
    }

    public function test_nomor_ganda_ditolak_walau_ditulis_berbeda(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);
        $this->penerima(['nomor' => '6281234567890']);

        $this->actingAs($super)
            ->post(route('admin.telegram.tambah'), [
                'nama' => 'Orang Lain',
                'nomor' => '+62 812 3456 7890',
            ])
            ->assertSessionHasErrors('nomor');

        $this->assertDatabaseCount('telegram_penerima', 1);
    }

    public function test_nomor_tidak_masuk_akal_ditolak(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)
            ->post(route('admin.telegram.tambah'), ['nama' => 'Siapa', 'nomor' => '0812'])
            ->assertSessionHasErrors('nomor');

        $this->assertDatabaseCount('telegram_penerima', 0);
    }

    public function test_admin_biasa_tidak_bisa_mendaftarkan_nomor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.telegram.tambah'), ['nama' => 'Siapa', 'nomor' => '081234567890'])
            ->assertRedirect();

        $this->assertDatabaseCount('telegram_penerima', 0);
    }

    /** Status "Menunggu konfirmasi" harus terbaca berbeda dari "Nonaktif". */
    public function test_panel_membedakan_menunggu_konfirmasi_dari_nonaktif(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $super = User::factory()->create(['role' => 'superadmin']);
        $this->menunggu();

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi')
            ->assertSee('nomor menunggu konfirmasi')
            // Lencananya bukan "Nonaktif": yang perlu dikerjakan sama sekali
            // berbeda — ini menunggu orangnya, bukan menunggu pengelola.
            ->assertDontSee('>Nonaktif<', false);
    }

    /**
     * Halaman panel ikut menampilkan galat terakhir dari Telegram.
     *
     * Diuji karena tanggalnya datang sebagai stempel waktu Unix dan diolah
     * Carbon di dalam Blade — nilai yang tidak terduga di sana menjatuhkan
     * seluruh halaman, bukan sekadar satu barisnya.
     */
    public function test_panel_menampilkan_galat_terakhir_dari_telegram(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            'url' => route('telegram.webhook'),
            'username' => 'UnsiaStoryBot',
            'last_error_message' => 'Wrong response from the webhook: 500',
            'last_error_date' => 1766300000,
        ]])]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('Wrong response from the webhook: 500')
            ->assertSee('Webhook terpasang');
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

    /**
     * Teks undangan disembunyikan selama link botnya belum terbaca.
     *
     * Sebelumnya teksnya tetap tampil lengkap dengan tulisan "[link bot
     * menyusul]" di tempat link, dan terlanjur disalin tangan lalu terkirim ke
     * penerima — yang kemudian tidak bisa berbuat apa-apa dengannya.
     */
    public function test_teks_undangan_disembunyikan_tanpa_nama_bot(): void
    {
        Http::fake(['api.telegram.org/*' => Http::failedConnection()]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertDontSee('Tinggal konfirmasi sekali')
            ->assertDontSee('menyusul')
            ->assertSee('belum bisa dibuat');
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
     * Teks undangan memuat link botnya, dan TIDAK memuat token.
     *
     * Token setara password bot, sedangkan teks ini memang dimaksudkan untuk
     * diteruskan ke orang lain lewat WhatsApp.
     */
    public function test_teks_undangan_memuat_link_bot_tanpa_token(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => [
            'username' => 'UnsiaStoryBot',
        ]])]);

        $super = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($super)->get(route('admin.telegram.index'))
            ->assertOk()
            ->assertSee('https://t.me/UnsiaStoryBot')
            ->assertSee('Bagikan nomor saya')
            ->assertDontSee(self::TOKEN);
    }

    public function test_superadmin_bisa_menonaktifkan_penerima(): void
    {
        $super = User::factory()->create(['role' => 'superadmin']);
        $penerima = $this->penerima();

        $this->actingAs($super)
            ->patch(route('admin.telegram.aktif', $penerima))
            ->assertRedirect();

        $this->assertFalse($penerima->fresh()->aktif);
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
        $this->penerima();
        $callback = $this->permintaan();

        $this->assertDatabaseCount('telegram_pesan_callback', 1);

        $callback->delete();

        $this->assertDatabaseCount('telegram_pesan_callback', 0);
    }

    public function test_tabel_penerima_menolak_chat_id_ganda(): void
    {
        $this->penerima(['chat_id' => '555']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        $this->penerima(['chat_id' => '555']);
    }
}

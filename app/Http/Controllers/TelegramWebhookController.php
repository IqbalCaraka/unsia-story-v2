<?php

namespace App\Http\Controllers;

use App\Models\CallbackRequest;
use App\Models\TelegramGrup;
use App\Services\NotifikasiCallback;
use App\Services\Telegram;
use App\Support\PesanCallback;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Menerima pembaruan dari Telegram: tombol yang ditekan, perintah yang diketik,
 * dan pemberitahuan saat bot ditambahkan ke atau dikeluarkan dari grup.
 *
 * ALAMAT INI TERBUKA UNTUK UMUM — tidak ada login, dan tidak ada token CSRF.
 * Telegram tidak bisa memenuhi keduanya. Yang menjaganya empat lapis:
 *
 *   1. Header X-Telegram-Bot-Api-Secret-Token harus cocok. Nilainya hanya
 *      diketahui Telegram dan server ini, dan dikirim pada setiap permintaan.
 *   2. Chat pengirimnya harus grup yang SUDAH DISETUJUI Super Admin di panel.
 *   3. Grup baru tidak pernah langsung aktif — ia hanya tercatat sebagai
 *      menunggu, dan hanya kalau belum ada grup lain yang aktif.
 *   4. Isi callback_data harus cocok persis dengan bentuk yang dikenal.
 *
 * Tanpa lapis pertama, siapa pun yang menebak alamat ini bisa menandai seluruh
 * permintaan callback sebagai sudah dihubungi, dan daftar kerja admin berhenti
 * mencerminkan kenyataan. Tanpa lapis kedua dan ketiga, siapa pun cukup
 * menambahkan bot ini ke grupnya sendiri lalu mengetik /belum untuk membaca
 * nama dan nomor telepon seluruh prospek — botnya publik, dan username-nya
 * mudah ditebak.
 */
class TelegramWebhookController extends Controller
{
    public function __construct(
        private Telegram $telegram,
        private NotifikasiCallback $notifikasi,
    ) {}

    public function __invoke(Request $request): Response
    {
        if (! $this->rahasiaCocok($request)) {
            // 403, bukan 200. Telegram yang sah tidak akan pernah sampai ke
            // sini, jadi tidak ada percobaan ulang yang perlu dicegah — dan
            // penolakan yang menyamar sebagai keberhasilan hanya menyulitkan
            // saat webhook-nya sendiri yang salah pasang.
            return response('Ditolak', 403);
        }

        try {
            $update = $request->json()->all();

            if (isset($update['callback_query'])) {
                $this->tanganiTombol($update['callback_query']);
            } elseif (isset($update['my_chat_member'])) {
                $this->tanganiKeanggotaan($update['my_chat_member']);
            } elseif (isset($update['message'])) {
                $this->tanganiPesan($update['message']);
            }
        } catch (\Throwable $e) {
            // Galat ditelan dan tetap dijawab 200. Telegram mengulang
            // pengiriman untuk setiap respons di luar 2xx, jadi satu pembaruan
            // yang memicu galat akan dikirim berulang kali selamanya — dan
            // setiap pengulangannya memicu galat yang sama.
            Log::error('Galat saat memproses pembaruan Telegram', [
                'galat' => $e->getMessage(),
            ]);
        }

        return response('', 200);
    }

    /**
     * Membandingkan rahasia webhook dengan cara yang tahan pengukuran waktu.
     *
     * hash_equals, bukan ===. Perbandingan teks biasa berhenti pada aksara
     * pertama yang berbeda, sehingga lama pembandingannya membocorkan berapa
     * banyak aksara awal yang sudah benar.
     */
    private function rahasiaCocok(Request $request): bool
    {
        return hash_equals(
            $this->telegram->rahasiaWebhook(),
            (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Bot ditambahkan ke atau dikeluarkan dari grup
    |--------------------------------------------------------------------------
    */

    /**
     * Status keanggotaan bot di sebuah chat berubah.
     *
     * Telegram hanya mengirimkan pembaruan ini tentang bot ini sendiri, tidak
     * tentang anggota lain — jadi tidak perlu memeriksa siapa yang dimaksud.
     *
     * @param  array<string, mixed>  $pembaruan
     */
    private function tanganiKeanggotaan(array $pembaruan): void
    {
        $chatId = $this->chatId($pembaruan['chat']['id'] ?? null);
        $jenis = (string) ($pembaruan['chat']['type'] ?? '');
        $status = (string) ($pembaruan['new_chat_member']['status'] ?? '');

        if ($chatId === null) {
            return;
        }

        // Chat pribadi ikut mengirim pembaruan ini — saat orangnya memblokir
        // atau membuka blokir bot. Tidak ada yang perlu dikerjakan di sana.
        if (! in_array($jenis, ['group', 'supergroup'], true)) {
            return;
        }

        if (in_array($status, ['left', 'kicked'], true)) {
            $this->lupakanGrup($chatId);

            return;
        }

        if (! in_array($status, ['member', 'administrator'], true)) {
            return;
        }

        $this->catatGrupBaru($chatId, $pembaruan['chat']['title'] ?? null);
    }

    /**
     * Mencatat grup yang baru menambahkan bot, atau menolaknya.
     *
     * Grup yang sudah terdaftar — baik aktif maupun masih menunggu — hanya
     * diperbarui judulnya. Bot yang dikeluarkan lalu ditambahkan lagi tidak
     * boleh kehilangan persetujuan yang sudah diberikan.
     */
    private function catatGrupBaru(string $chatId, ?string $judul): void
    {
        $sudahAda = TelegramGrup::query()->where('chat_id', $chatId)->first();

        if ($sudahAda !== null) {
            $sudahAda->update(['judul' => $judul ?: $sudahAda->judul]);

            $this->telegram->kirim($chatId, $sudahAda->aktif
                ? "✅ <b>Grup ini sudah disetujui.</b>\n\n"
                    ."Notifikasi permintaan callback akan masuk ke sini.\n\n"
                    .$this->daftarPerintah()
                : "⏳ <b>Grup ini masih menunggu persetujuan</b> Super Admin di "
                    .'Panel &gt; Notifikasi Telegram.');

            return;
        }

        /*
         | Hanya satu grup yang boleh aktif, dan penolakannya dikerjakan di sini
         | — bukan diserahkan ke Super Admin yang mungkin lupa memeriksa daftar
         | yang menunggu.
         |
         | Botnya langsung keluar, tidak sekadar membalas. Bot yang tinggal di
         | grup yang tidak dilayaninya adalah satu tempat lagi yang perlu
         | diingat saat menelusuri ke mana notifikasi bisa bocor.
         */
        if (TelegramGrup::aktif() !== null) {
            Log::warning('Bot Telegram ditambahkan ke grup asing', ['chat_id' => $chatId]);

            $this->telegram->kirim($chatId,
                "⛔ <b>Bot ini sudah terikat pada grup lain.</b>\n\n"
                .'Satu bot hanya melayani satu grup. Bot akan keluar dari sini.');

            $this->telegram->keluarDariChat($chatId);

            return;
        }

        TelegramGrup::create([
            'chat_id' => $chatId,
            'judul' => $judul,
            'aktif' => false,
        ]);

        $this->telegram->kirim($chatId,
            "👋 <b>Bot Notifikasi Prospek UNSIA Story</b>\n\n"
            ."Grup ini sudah tercatat, tetapi <b>belum disetujui</b>.\n\n"
            ."Super Admin perlu menyetujuinya di Panel &gt; Notifikasi Telegram. "
            ."Sesudah itu setiap permintaan callback baru akan masuk ke sini.");
    }

    /**
     * Bot dikeluarkan dari grup.
     *
     * Barisnya dihapus, termasuk kalau grup itu yang sedang aktif. Membiarkan
     * baris aktif yang botnya sudah tidak ada di sana membuat panel melaporkan
     * kesiapan yang tidak ada, dan tiap permintaan callback mencoba mengirim
     * ke tempat yang pasti menolaknya.
     */
    private function lupakanGrup(string $chatId): void
    {
        TelegramGrup::query()->where('chat_id', $chatId)->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Tombol
    |--------------------------------------------------------------------------
    */

    /**
     * Tombol pada sebuah kartu permintaan callback ditekan.
     *
     * @param  array<string, mixed>  $query
     */
    private function tanganiTombol(array $query): void
    {
        $queryId = (string) ($query['id'] ?? '');
        $chatId = $this->chatId($query['message']['chat']['id'] ?? null);

        if ($queryId === '') {
            return;
        }

        if (! TelegramGrup::berhak($chatId)) {
            $this->telegram->jawabTombol($queryId, 'Grup ini tidak berhak.', true);

            return;
        }

        $aksi = PesanCallback::bacaData($query['data'] ?? null);

        if ($aksi === null) {
            $this->telegram->jawabTombol($queryId, 'Tombol ini sudah tidak berlaku.', true);

            return;
        }

        $callback = CallbackRequest::find($aksi['id']);

        if ($callback === null) {
            $this->telegram->jawabTombol($queryId, 'Permintaan ini sudah dihapus.', true);

            return;
        }

        $status = match ($aksi['aksi']) {
            'done' => 'contacted',
            'nowa' => 'wa_not_found',
            default => 'pending',
        };

        /*
         | Status yang sudah sama tidak ditulis ulang.
         |
         | Ini jalur yang sering terjadi, bukan jarang: dua orang di grup yang
         | sama menekan tombolnya hampir bersamaan. Yang kedua perlu tahu bahwa
         | rekannya sudah menanganinya — bukan menerima konfirmasi seakan
         | dialah yang pertama.
         */
        if ($callback->status === $status) {
            $this->telegram->jawabTombol($queryId, 'Sudah ditandai sebelumnya.');
            $this->notifikasi->perbarui($callback);

            return;
        }

        $callback->update(['status' => $status]);

        $this->telegram->jawabTombol($queryId, match ($status) {
            'contacted' => '✅ Ditandai sudah dihubungi',
            'wa_not_found' => '⚠️ Ditandai WA tidak ditemukan',
            default => '↩️ Dikembalikan ke Belum ditindaklanjuti',
        });

        $this->notifikasi->perbarui($callback);
    }

    /*
    |--------------------------------------------------------------------------
    | Perintah
    |--------------------------------------------------------------------------
    */

    /**
     * Pesan teks masuk.
     *
     * @param  array<string, mixed>  $pesan
     */
    private function tanganiPesan(array $pesan): void
    {
        $chatId = $this->chatId($pesan['chat']['id'] ?? null);
        $jenis = (string) ($pesan['chat']['type'] ?? '');
        $teks = trim((string) ($pesan['text'] ?? ''));

        if ($chatId === null || $teks === '') {
            return;
        }

        // Perintah di grup datang sebagai "/belum@NamaBot". Akhirannya dibuang
        // supaya perintah yang sama bekerja baik disebut nama botnya maupun
        // tidak.
        $perintah = strtolower(preg_replace('/@\S+$/', '', strtok($teks, ' ') ?: ''));

        /*
         | Chat pribadi tidak dilayani sama sekali.
         |
         | Bot ini hanya bekerja di grup yang disetujui. Membalas pertanyaan di
         | chat pribadi — sekalipun hanya "tidak berhak" — membuat orang asing
         | tahu bahwa botnya hidup dan ada sesuatu yang dijaga di baliknya.
         | Yang dijawab cuma /start, supaya orang yang salah masuk tidak
         | menyangka botnya rusak.
         */
        if (! in_array($jenis, ['group', 'supergroup'], true)) {
            if ($perintah === '/start') {
                $this->telegram->kirim($chatId,
                    "Bot ini hanya bekerja di dalam grup tim yang sudah disetujui "
                    .'pengelola, bukan lewat chat pribadi.');
            }

            return;
        }

        match ($perintah) {
            '/start', '/status' => $this->status($chatId),
            '/belum' => $this->belum($chatId),
            default => $this->bantuanKalauBerhak($chatId),
        };
    }

    private function status(string $chatId): void
    {
        if (TelegramGrup::berhak($chatId)) {
            $this->telegram->kirim($chatId,
                "✅ <b>Grup ini aktif.</b>\n\n"
                ."Setiap permintaan callback baru masuk ke sini.\n\n"
                .$this->daftarPerintah());

            return;
        }

        $this->telegram->kirim($chatId,
            "⏳ <b>Grup ini belum disetujui.</b>\n\n"
            .'Minta Super Admin menyetujuinya di Panel &gt; Notifikasi Telegram.');
    }

    /**
     * Daftar permintaan yang belum ditindaklanjuti.
     *
     * Dikirim sebagai satu pesan ringkasan, lalu satu kartu per permintaan.
     * Kartunya perlu berdiri sendiri karena tombol di Telegram selalu melekat
     * pada satu pesan — daftar sepuluh baris dalam satu pesan tidak bisa punya
     * sepuluh pasang tombol yang jelas milik baris mana.
     */
    private function belum(string $chatId): void
    {
        if (! TelegramGrup::berhak($chatId)) {
            $this->telegram->kirim($chatId, '⛔ Grup ini belum disetujui.');

            return;
        }

        $maks = (int) config('telegram.maks_daftar', 10);

        $total = CallbackRequest::query()->where('status', 'pending')->count();

        // Yang TERLAMA lebih dulu, bukan yang terbaru. Daftar ini adalah
        // antrean kerja, dan yang paling lama menunggu adalah yang paling
        // mendesak — bukan yang baru saja masuk.
        $antre = CallbackRequest::query()
            ->where('status', 'pending')
            ->oldest()
            ->limit($maks)
            ->get();

        $this->telegram->kirim($chatId,
            PesanCallback::ringkasanBelum($total, $antre->count()));

        foreach ($antre as $callback) {
            $this->notifikasi->kirimKe($chatId, $callback);
        }
    }

    /**
     * Perintah yang tidak dikenal.
     *
     * Hanya dijawab di grup yang berhak. Grup yang belum disetujui tidak
     * dibalas apa pun untuk tiap pesan asing yang lewat — bot yang menyahut
     * setiap kalimat di grup orang lain hanya mengganggu, dan grup itu sudah
     * diberi tahu statusnya saat botnya ditambahkan.
     */
    private function bantuanKalauBerhak(string $chatId): void
    {
        if (! TelegramGrup::berhak($chatId)) {
            return;
        }

        $this->telegram->kirim($chatId, $this->daftarPerintah());
    }

    private function daftarPerintah(): string
    {
        return "<b>Perintah yang tersedia</b>\n"
            ."/belum — berapa dan siapa yang belum ditindaklanjuti\n"
            .'/status — status grup ini';
    }

    /**
     * Chat id sebagai teks, atau null kalau tidak ada.
     *
     * Selalu diperlakukan sebagai teks, tidak pernah sebagai bilangan: chat id
     * grup berbentuk -100 diikuti belasan digit, dan pembandingannya dengan
     * kolom basis data harus persis.
     */
    private function chatId(mixed $nilai): ?string
    {
        if ($nilai === null || is_array($nilai)) {
            return null;
        }

        $teks = (string) $nilai;

        return preg_match('/^-?\d+$/', $teks) ? $teks : null;
    }
}

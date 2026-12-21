<?php

namespace App\Http\Controllers;

use App\Models\CallbackRequest;
use App\Models\TelegramPenerima;
use App\Services\NotifikasiCallback;
use App\Services\Telegram;
use App\Support\PesanCallback;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Menerima pembaruan dari Telegram: tombol yang ditekan dan perintah yang
 * diketik.
 *
 * ALAMAT INI TERBUKA UNTUK UMUM — tidak ada login, dan tidak ada token CSRF.
 * Telegram tidak bisa memenuhi keduanya. Yang menjaganya empat lapis:
 *
 *   1. Header X-Telegram-Bot-Api-Secret-Token harus cocok. Nilainya hanya
 *      diketahui Telegram dan server ini, dan dikirim pada setiap permintaan.
 *   2. Chat pengirimnya harus terdaftar dan aktif di tabel penerima.
 *   3. Nomor yang mendaftar harus sudah ada di daftar putih, DAN harus terbukti
 *      milik pengirimnya sendiri — bukan kartu kontak orang lain.
 *   4. Isi callback_data harus cocok persis dengan bentuk yang dikenal.
 *
 * Tanpa lapis pertama, siapa pun yang menebak alamat ini bisa menandai seluruh
 * permintaan callback sebagai sudah dihubungi, dan daftar kerja admin berhenti
 * mencerminkan kenyataan. Tanpa lapis kedua, siapa pun yang menemukan botnya
 * bisa mengetik /belum lalu membaca nama dan nomor telepon seluruh prospek.
 * Tanpa lapis ketiga, siapa pun yang punya nomor pengelola di buku alamatnya
 * bisa meneruskan kartu kontaknya lalu masuk sebagai dia.
 */
class TelegramWebhookController extends Controller
{
    /**
     * Percobaan konfirmasi nomor yang ditolak, per chat, per jam.
     *
     * Bukan untuk menahan tebakan — tidak ada yang bisa ditebak, sebab nomornya
     * datang dari Telegram dan bukan diketik. Gunanya menahan banjir percobaan
     * dari satu chat, yang kalau dibiarkan hanya memenuhi log dan menghabiskan
     * jatah permintaan ke Bot API.
     */
    private const MAKS_TOLAK = 5;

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

        if (! TelegramPenerima::berhak($chatId)) {
            $this->telegram->jawabTombol($queryId, 'Chat ini tidak terdaftar.', true);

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
         | Ini jalur yang sering terjadi, bukan jarang: dua penerima menekan
         | tombol yang sama hampir bersamaan, atau salinan pesan di satu ponsel
         | belum sempat diperbarui. Yang kedua perlu tahu bahwa rekannya sudah
         | menanganinya — bukan menerima konfirmasi seakan dialah yang pertama.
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

        // Seluruh salinan diperbarui, bukan hanya yang tombolnya ditekan.
        $this->notifikasi->perbarui($callback);
    }

    /**
     * Pesan teks masuk — perintah, atau sekadar sapaan.
     *
     * @param  array<string, mixed>  $pesan
     */
    private function tanganiPesan(array $pesan): void
    {
        $chatId = $this->chatId($pesan['chat']['id'] ?? null);

        if ($chatId === null) {
            return;
        }

        // Nomor yang dibagikan lewat tombol datang sebagai "contact", bukan
        // sebagai teks. Diperiksa lebih dulu karena pesan semacam ini tidak
        // punya isi teks sama sekali.
        if (isset($pesan['contact'])) {
            $this->konfirmasiNomor($chatId, $pesan);

            return;
        }

        $teks = trim((string) ($pesan['text'] ?? ''));

        if ($teks === '') {
            return;
        }

        // Perintah di grup datang sebagai "/belum@NamaBot". Akhirannya dibuang
        // supaya perintah yang sama bekerja di chat pribadi maupun di grup.
        $perintah = strtolower(preg_replace('/@\S+$/', '', strtok($teks, ' ') ?: ''));

        match ($perintah) {
            '/start' => $this->mulai($chatId),
            '/belum' => $this->belum($chatId),
            '/stop' => $this->berhenti($chatId),
            default => $this->bantuan($chatId),
        };
    }

    private function mulai(string $chatId): void
    {
        if (TelegramPenerima::berhak($chatId)) {
            $this->telegram->kirimTanpaPapanTuts($chatId,
                "✅ <b>Chat ini sudah terdaftar.</b>\n\n"
                ."Notifikasi permintaan callback akan masuk ke sini.\n\n"
                .$this->daftarPerintah()
            );

            return;
        }

        // Tidak ada kode yang perlu diketik. Yang diminta nomornya sendiri,
        // dan Telegram yang mengirimkannya — jadi tidak ada yang bisa
        // diteruskan, difoto, atau tertinggal di layar orang lain.
        $this->telegram->kirimMintaKontak($chatId,
            "👋 <b>Bot Notifikasi Prospek UNSIA Story</b>\n\n"
            ."Chat ini <b>belum terdaftar</b>.\n\n"
            ."Tekan tombol <b>📱 Bagikan nomor saya</b> di bawah untuk mengonfirmasi "
            ."bahwa Anda pemilik nomor yang didaftarkan pengelola.\n\n"
            ."Kalau tombolnya tidak muncul, ketik /start sekali lagi."
        );
    }

    /**
     * Nomor dibagikan lewat tombol. Dicocokkan dengan daftar putih.
     *
     * DUA PEMERIKSAAN, DAN KEDUANYA WAJIB.
     *
     * Pertama: nomor yang dikirim harus MILIK PENGIRIMNYA. Telegram
     * mengizinkan siapa pun meneruskan kartu kontak orang lain dari buku
     * alamatnya, dan kartu itu datang lewat jalur yang sama persis. Tanpa
     * pemeriksaan contact.user_id === from.id, siapa pun yang punya nomor
     * pengelola di kontaknya bisa meneruskannya lalu masuk sebagai dia.
     *
     * Kedua: nomornya harus sudah ada di daftar putih. Nomor yang benar-benar
     * miliknya sendiri pun tidak cukup kalau pengelola tidak pernah
     * mendaftarkannya.
     *
     * @param  array<string, mixed>  $pesan
     */
    private function konfirmasiNomor(string $chatId, array $pesan): void
    {
        $kunci = 'telegram-konfirmasi:'.$chatId;

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_TOLAK)) {
            $this->telegram->kirimTanpaPapanTuts($chatId,
                '⛔ Terlalu banyak percobaan. Coba lagi satu jam lagi.');

            return;
        }

        $kontak = $pesan['contact'];
        $pemilik = isset($kontak['user_id']) ? (string) $kontak['user_id'] : null;
        $pengirim = isset($pesan['from']['id']) ? (string) $pesan['from']['id'] : null;

        if ($pemilik === null || $pengirim === null || ! hash_equals($pengirim, $pemilik)) {
            RateLimiter::hit($kunci, 3600);

            Log::warning('Kartu kontak orang lain dikirim ke bot Telegram', [
                'chat_id' => $chatId,
            ]);

            $this->telegram->kirimTanpaPapanTuts($chatId,
                "❌ Itu nomor orang lain.\n\n"
                .'Tekan tombol <b>📱 Bagikan nomor saya</b>, jangan melampirkan kontak '
                .'dari buku alamat. Ketik /start untuk memunculkan tombolnya lagi.');

            return;
        }

        $penerima = TelegramPenerima::cariNomor($kontak['phone_number'] ?? null);

        if ($penerima === null) {
            RateLimiter::hit($kunci, 3600);

            // Nomornya TIDAK disebut ulang dalam balasan. Bot yang memulangkan
            // nomor yang baru dikirim hanya memastikan bahwa nomor itu memang
            // terbaca, dan balasan ini bisa terbaca orang lain di layar yang
            // sama.
            $this->telegram->kirimTanpaPapanTuts($chatId,
                "❌ <b>Nomor Anda belum didaftarkan.</b>\n\n"
                .'Minta pengelola mendaftarkan nomor Anda lebih dulu di '
                .'Panel &gt; Notifikasi Telegram, lalu ketik /start lagi.');

            return;
        }

        if (! $penerima->aktif) {
            $this->telegram->kirimTanpaPapanTuts($chatId,
                "⏸ Nomor Anda terdaftar tetapi sedang <b>dinonaktifkan</b> pengelola.\n\n"
                .'Hubungi pengelola untuk mengaktifkannya kembali.');

            return;
        }

        RateLimiter::clear($kunci);

        /*
         | Chat id lama ditimpa, bukan ditolak.
         |
         | Orang yang ganti ponsel atau membuat ulang akun Telegram-nya punya
         | chat id baru dengan nomor yang sama. Menolaknya akan membuat
         | pengelola harus menghapus lalu mendaftarkan ulang nomornya — padahal
         | Telegram sudah membuktikan bahwa ia pemilik nomor yang sama.
         */
        $penerima->chat_id = $chatId;
        $penerima->nama = trim(
            ($pesan['from']['first_name'] ?? '').' '.($pesan['from']['last_name'] ?? '')
        ) ?: $penerima->nama;
        $penerima->username = $pesan['from']['username'] ?? null;
        $penerima->save();

        $this->telegram->kirimTanpaPapanTuts($chatId,
            "✅ <b>Terkonfirmasi.</b>\n\n"
            ."Mulai sekarang setiap permintaan callback baru dikirim ke chat ini.\n\n"
            .$this->daftarPerintah()
        );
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
        if (! TelegramPenerima::berhak($chatId)) {
            $this->telegram->kirim($chatId, '⛔ Chat ini tidak terdaftar.');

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

    private function berhenti(string $chatId): void
    {
        $penerima = TelegramPenerima::cariChat($chatId);

        if ($penerima === null) {
            $this->telegram->kirim($chatId, 'Chat ini memang belum terdaftar.');

            return;
        }

        $penerima->update(['aktif' => false]);

        $this->telegram->kirim($chatId,
            "🔕 <b>Notifikasi dihentikan.</b>\n\n"
            .'Minta pengelola mengaktifkannya lagi dari panel kalau ingin menerimanya '
            .'kembali. Nomor Anda tetap tercatat.');
    }

    private function bantuan(string $chatId): void
    {
        $this->telegram->kirim($chatId, $this->daftarPerintah());
    }

    private function daftarPerintah(): string
    {
        return "<b>Perintah yang tersedia</b>\n"
            ."/belum — berapa dan siapa yang belum ditindaklanjuti\n"
            ."/stop — berhenti menerima notifikasi\n"
            .'/start — status pendaftaran chat ini';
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

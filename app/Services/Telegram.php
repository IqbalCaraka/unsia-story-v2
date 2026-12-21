<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pembungkus tipis Bot API Telegram.
 *
 * KENAPA DITULIS SENDIRI, BUKAN MEMAKAI PUSTAKA
 * Server ini tidak punya Terminal maupun composer, dan folder vendor tidak ikut
 * di repositori. Pustaka apa pun yang ditambahkan lewat composer tidak akan
 * pernah sampai ke sana. Yang dipakai di sini cuma empat metode HTTP biasa,
 * jadi menuliskannya sendiri lebih murah daripada memaksa jalur pemasangan yang
 * tidak ada.
 *
 * KENAPA TIDAK ADA YANG DILEMPAR KE ATAS
 * Pengirimannya menumpang pada permintaan HTTP pengunjung yang baru saja
 * mengisi formulir callback. Telegram yang sedang mati, token yang salah, atau
 * jaringan yang putus TIDAK BOLEH membuat permintaan callback-nya ikut gagal —
 * yang hilang bukan notifikasi internal, melainkan calon mahasiswa. Karena itu
 * tiap kegagalan di sini dicatat ke log lalu ditelan.
 */
class Telegram
{
    private const DASAR = 'https://api.telegram.org/bot';

    /**
     * Apakah bot ini siap dipakai.
     *
     * Dua syarat terpisah dengan sengaja: token yang kosong berarti belum
     * dipasang sama sekali, sedangkan saklar yang mati berarti sengaja
     * didiamkan. Keduanya menghasilkan diam yang sama, tetapi yang pertama
     * perlu ditunjukkan sebagai "belum siap" di panel dan yang kedua tidak.
     */
    public function siap(): bool
    {
        return $this->token() !== null && (bool) config('telegram.aktif', true);
    }

    public function token(): ?string
    {
        $token = trim((string) config('telegram.token', ''));

        return $token === '' ? null : $token;
    }

    /**
     * Rahasia yang dicocokkan dengan header X-Telegram-Bot-Api-Secret-Token.
     */
    public function rahasiaWebhook(): string
    {
        $rahasia = trim((string) config('telegram.rahasia_webhook', ''));

        if ($rahasia !== '') {
            return $rahasia;
        }

        return hash_hmac('sha256', 'telegram-webhook', (string) config('app.key'));
    }

    /**
     * Mengirim satu pesan. Memulangkan message_id, atau null kalau gagal.
     *
     * @param  array<int, array<int, array<string, string>>>  $tombol
     */
    public function kirim(string $chatId, string $teks, array $tombol = []): ?int
    {
        $data = [
            'chat_id' => $chatId,
            'text' => $teks,
            'parse_mode' => 'HTML',
            // Pratinjau tautan dimatikan: tiap pesan memuat tautan wa.me dan
            // tautan panel, dan kartu pratinjaunya membuat notifikasi yang
            // seharusnya ringkas memenuhi satu layar penuh.
            'link_preview_options' => ['is_disabled' => true],
        ];

        if ($tombol !== []) {
            $data['reply_markup'] = ['inline_keyboard' => $tombol];
        }

        $hasil = $this->panggil('sendMessage', $data);

        return isset($hasil['result']['message_id'])
            ? (int) $hasil['result']['message_id']
            : null;
    }

    /**
     * Keluar dari sebuah grup.
     *
     * Dipakai saat bot ditambahkan ke grup yang tidak berhak. Membalas
     * penolakan lalu tetap tinggal di sana membuat botnya menumpuk di
     * grup-grup asing, dan tiap grup yang ditinggali adalah satu tempat lagi
     * yang perlu diingat saat menelusuri ke mana notifikasi bisa bocor.
     */
    public function keluarDariChat(string $chatId): bool
    {
        return isset($this->panggil('leaveChat', ['chat_id' => $chatId])['ok']);
    }

    /**
     * Mengganti isi dan tombol sebuah pesan yang sudah terkirim.
     *
     * Dipakai sesudah tombol ditekan. Tanpa ini, tombol "Sudah dihubungi"
     * tetap terlihat bisa ditekan sesudah ditekan — dan penerima berikutnya
     * tidak punya cara tahu bahwa rekannya sudah menanganinya.
     *
     * @param  array<int, array<int, array<string, string>>>  $tombol
     */
    public function sunting(string $chatId, int $messageId, string $teks, array $tombol = []): bool
    {
        $data = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $teks,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ];

        if ($tombol !== []) {
            $data['reply_markup'] = ['inline_keyboard' => $tombol];
        }

        return isset($this->panggil('editMessageText', $data)['ok']);
    }

    /**
     * Menjawab tombol yang baru ditekan.
     *
     * WAJIB dipanggil, sekalipun tidak ada yang perlu dikatakan. Selama
     * callback query belum dijawab, Telegram menampilkan lingkaran berputar di
     * atas tombolnya sampai batas waktu habis, dan penekannya mengira
     * perintahnya tidak sampai lalu menekan lagi.
     */
    public function jawabTombol(string $callbackQueryId, string $teks = '', bool $peringatan = false): bool
    {
        return isset($this->panggil('answerCallbackQuery', [
            'callback_query_id' => $callbackQueryId,
            'text' => $teks,
            'show_alert' => $peringatan,
        ])['ok']);
    }

    /**
     * Memberi tahu Telegram ke mana harus mengirim pembaruan.
     *
     * Hanya perlu dijalankan sekali, dan diulang kalau alamat situs atau
     * APP_KEY berganti. Dikerjakan lewat tombol di panel, sebab server ini
     * tidak punya Terminal untuk menjalankan perintah artisan.
     *
     * @return array<string, mixed>
     */
    public function pasangWebhook(string $url): array
    {
        return $this->panggil('setWebhook', [
            'url' => $url,
            'secret_token' => $this->rahasiaWebhook(),
            /*
             | Tiga jenis pembaruan yang dipakai.
             |
             | my_chat_member memberi tahu saat bot ditambahkan ke atau
             | dikeluarkan dari sebuah grup — dan Telegram hanya mengirimkannya
             | tentang bot ini sendiri, tidak tentang anggota lain. Tanpanya,
             | grup baru hanya bisa tercatat kalau ada yang ingat mengetik
             | perintah di sana, dan yang lupa akan menyangka botnya rusak.
             |
             | Membatasi sisanya menghemat permintaan masuk yang pasti
             | diabaikan, dan mengurangi permukaan yang perlu dipikirkan.
             */
            'allowed_updates' => ['message', 'callback_query', 'my_chat_member'],
            // Pembaruan yang menumpuk selama webhook belum terpasang dibuang.
            // Tanpa ini, memasang webhook akan membanjiri panel dengan perintah
            // berminggu-minggu lalu, dijalankan sekaligus.
            'drop_pending_updates' => true,
        ]);
    }

    /** @return array<string, mixed> */
    public function infoWebhook(): array
    {
        return $this->panggil('getWebhookInfo')['result'] ?? [];
    }

    /** @return array<string, mixed> */
    public function infoBot(): array
    {
        return $this->panggil('getMe')['result'] ?? [];
    }

    /**
     * Satu permintaan ke Bot API.
     *
     * Memulangkan array kosong pada kegagalan apa pun, termasuk galat yang
     * dikirim Telegram sendiri — pemanggilnya hanya perlu tahu "berhasil atau
     * tidak", dan rinciannya masuk ke log, bukan ke layar pengunjung.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function panggil(string $metode, array $data = []): array
    {
        $token = $this->token();

        if ($token === null) {
            return [];
        }

        try {
            $respons = Http::timeout((int) config('telegram.batas_detik', 5))
                ->connectTimeout((int) config('telegram.batas_sambung_detik', 3))
                ->acceptJson()
                ->asJson()
                ->post(self::DASAR.$token.'/'.$metode, $data);

            $isi = $respons->json();

            if (! is_array($isi) || ($isi['ok'] ?? false) !== true) {
                Log::warning('Telegram menolak permintaan', [
                    'metode' => $metode,
                    'kode' => $respons->status(),
                    // description dari Telegram, bukan seluruh badan respons:
                    // badan lengkapnya memuat isi pesan, dan isi pesan callback
                    // memuat nama serta nomor telepon pengunjung.
                    'alasan' => is_array($isi) ? ($isi['description'] ?? null) : null,
                ]);

                return [];
            }

            return $isi;
        } catch (\Throwable $e) {
            Log::warning('Gagal menghubungi Telegram', [
                'metode' => $metode,
                'galat' => $e->getMessage(),
            ]);

            return [];
        }
    }
}

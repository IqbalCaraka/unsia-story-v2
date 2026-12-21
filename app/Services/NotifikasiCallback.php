<?php

namespace App\Services;

use App\Models\CallbackRequest;
use App\Models\TelegramGrup;
use App\Models\TelegramPesanCallback;
use App\Support\PesanCallback;
use Illuminate\Support\Facades\Log;

/**
 * Mengirim dan memperbarui notifikasi permintaan callback di Telegram.
 *
 * SELURUH ISI BERKAS INI TIDAK BOLEH MELEMPAR APA PUN.
 *
 * Pengirimannya dipicu oleh peristiwa "created" pada CallbackRequest, yang
 * berjalan di tengah permintaan HTTP pengunjung yang baru saja menekan tombol
 * kirim. Galat apa pun di sini — tabel yang migrasinya belum jalan, token
 * salah, Telegram sedang mati — akan muncul sebagai halaman galat di hadapan
 * calon mahasiswa yang datanya sebenarnya sudah tersimpan. Yang boleh hilang
 * adalah notifikasinya, bukan orangnya.
 */
class NotifikasiCallback
{
    public function __construct(private Telegram $telegram) {}

    /**
     * Mengirim notifikasi permintaan baru ke grup yang aktif.
     */
    public function kirimBaru(CallbackRequest $callback): void
    {
        if (! $this->telegram->siap()) {
            return;
        }

        try {
            $chatId = TelegramGrup::chatAktif();

            if ($chatId === null) {
                return;
            }

            $messageId = $this->telegram->kirim(
                $chatId,
                PesanCallback::teks($callback),
                PesanCallback::tombol($callback)
            );

            TelegramGrup::catatHasil(
                $chatId,
                $messageId === null ? 'Pengiriman notifikasi gagal' : null
            );

            if ($messageId !== null) {
                $this->catatSalinan($callback, $chatId, $messageId);
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi callback ke Telegram', [
                'callback_id' => $callback->id,
                'galat' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Mengirim satu kartu permintaan ke satu chat, untuk perintah /belum.
     *
     * Salinannya ikut dicatat, jadi kartu yang muncul lewat /belum sama
     * berfungsinya dengan notifikasi aslinya — termasuk ikut diperbarui saat
     * penerima lain menekan tombol.
     */
    public function kirimKe(string $chatId, CallbackRequest $callback): void
    {
        if (! $this->telegram->siap()) {
            return;
        }

        try {
            $messageId = $this->telegram->kirim(
                $chatId,
                PesanCallback::teks($callback),
                PesanCallback::tombol($callback)
            );

            if ($messageId !== null) {
                $this->catatSalinan($callback, $chatId, $messageId);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim kartu callback', [
                'callback_id' => $callback->id,
                'galat' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Memperbarui pesan yang sudah terkirim sesudah statusnya berubah.
     *
     * Dipanggil sesudah tombol ditekan. Tanpa ini, kartu yang sudah ditandai
     * tetap memperlihatkan tombol "Sudah dihubungi" yang seakan masih perlu
     * ditekan — dan orang kedua di grup menghubungi orang yang sama.
     *
     * Dikerjakan atas SEMUA salinan yang tercatat, bukan hanya satu. Biasanya
     * memang cuma ada satu, tetapi grup yang pernah berganti meninggalkan
     * salinan di grup lama, dan menyunting keduanya lebih murah daripada
     * menebak mana yang masih berlaku.
     */
    public function perbarui(CallbackRequest $callback): void
    {
        if (! $this->telegram->siap()) {
            return;
        }

        try {
            $teks = PesanCallback::teks($callback);
            $tombol = PesanCallback::tombol($callback);

            $salinan = TelegramPesanCallback::query()
                ->where('callback_request_id', $callback->id)
                ->get();

            foreach ($salinan as $pesan) {
                $this->telegram->sunting($pesan->chat_id, $pesan->message_id, $teks, $tombol);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal memperbarui salinan notifikasi callback', [
                'callback_id' => $callback->id,
                'galat' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Mencatat satu salinan terkirim.
     *
     * updateOrCreate, bukan create: kunci uniknya ada di basis data, dan
     * pengiriman yang terulang — misalnya satu permintaan yang muncul lagi
     * lewat /belum — harus memperbarui nomor pesannya, bukan menabrak kunci
     * unik lalu menggagalkan seluruh pengiriman.
     */
    private function catatSalinan(CallbackRequest $callback, string $chatId, int $messageId): void
    {
        try {
            TelegramPesanCallback::updateOrCreate(
                ['callback_request_id' => $callback->id, 'chat_id' => $chatId],
                ['message_id' => $messageId],
            );
        } catch (\Throwable $e) {
            // Ditelan: pesannya sudah terkirim dan itu yang terpenting. Yang
            // hilang hanya kemampuan memperbaruinya belakangan.
            Log::warning('Gagal mencatat salinan pesan Telegram', [
                'callback_id' => $callback->id,
                'galat' => $e->getMessage(),
            ]);
        }
    }
}

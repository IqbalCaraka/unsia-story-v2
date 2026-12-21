<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Grup Telegram yang menerima notifikasi permintaan callback.
 *
 * HANYA SATU YANG BOLEH AKTIF.
 *
 * Bukan batasan teknis — pengirimannya sanggup ke berapa pun grup. Batasannya
 * disengaja: tiap grup aktif berarti satu salinan lagi nama dan nomor telepon
 * seluruh prospek, di tempat yang daftar anggotanya tidak diatur dari panel
 * ini. Satu grup bisa diperiksa isinya; lima grup tidak pernah benar-benar
 * diperiksa lagi.
 *
 * Grup baru tercatat sebagai MENUNGGU PERSETUJUAN, tidak pernah langsung
 * aktif. Botnya publik dan username-nya mudah ditebak, jadi siapa pun bisa
 * menambahkannya ke grupnya sendiri. Kalau yang baru menambahkan langsung
 * aktif, satu orang asing cukup menambahkan botnya lalu mengetik /belum.
 */
class TelegramGrup extends Model
{
    protected $table = 'telegram_grup';

    protected $fillable = ['chat_id', 'judul', 'aktif'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'terakhir_kirim_pada' => 'datetime',
        ];
    }

    /**
     * Grup yang sedang aktif, atau null kalau belum ada.
     *
     * Memulangkan null — bukan melempar — kalau tabelnya belum ada. Fungsi ini
     * dipanggil dari peristiwa penyimpanan CallbackRequest, jadi tabel yang
     * migrasinya belum dijalankan di server akan menggagalkan formulir callback
     * itu sendiri. Pengunjung tidak boleh kehilangan kesempatan dihubungi hanya
     * karena notifikasi internal belum siap.
     */
    public static function aktif(): ?self
    {
        try {
            return static::query()->where('aktif', true)->first();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca grup Telegram aktif', ['galat' => $e->getMessage()]);

            return null;
        }
    }

    /** Chat id grup aktif, atau null. */
    public static function chatAktif(): ?string
    {
        return static::aktif()?->chat_id;
    }

    /**
     * Apakah chat ini grup yang berhak memerintah bot.
     *
     * Dipakai di webhook sebelum perintah apa pun dijalankan. Tanpanya, siapa
     * pun yang menemukan bot ini bisa mengetik /belum dan membaca nama serta
     * nomor telepon seluruh prospek yang belum dihubungi.
     */
    public static function berhak(?string $chatId): bool
    {
        if ($chatId === null || $chatId === '') {
            return false;
        }

        try {
            return static::query()->where('aktif', true)->where('chat_id', $chatId)->exists();
        } catch (\Throwable $e) {
            Log::warning('Gagal memeriksa hak grup Telegram', ['galat' => $e->getMessage()]);

            // Gagal memeriksa berarti TIDAK berhak. Kegagalan pemeriksaan
            // keamanan yang dianggap lolos adalah lubang yang hanya terlihat
            // saat sudah dimanfaatkan.
            return false;
        }
    }

    /**
     * Menyetujui grup ini, dan menonaktifkan grup lain.
     *
     * Penonaktifan yang lain dikerjakan di sini, bukan diserahkan ke
     * pemanggilnya. Aturan "hanya satu yang aktif" yang bergantung pada
     * pemanggil yang ingat menegakkannya akan bertahan persis sampai ada jalur
     * kedua yang menyetujui grup.
     */
    public function setujui(): void
    {
        static::query()->where('id', '!=', $this->id)->update(['aktif' => false]);

        $this->update(['aktif' => true]);
    }

    /**
     * Mencatat bahwa pengiriman ke grup ini berhasil atau gagal.
     *
     * Hanya menyentuh kolom catatan, jadi tidak pernah menggagalkan pengiriman
     * yang baru saja berhasil.
     */
    public static function catatHasil(string $chatId, ?string $galat = null): void
    {
        try {
            static::query()->where('chat_id', $chatId)->update([
                'terakhir_kirim_pada' => now(),
                'galat_terakhir' => $galat,
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencatat hasil kirim Telegram', ['galat' => $e->getMessage()]);
        }
    }

    public function label(): string
    {
        return $this->judul ?: 'Grup '.$this->chat_id;
    }
}

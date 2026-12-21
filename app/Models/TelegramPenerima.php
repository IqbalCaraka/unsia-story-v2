<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Satu chat Telegram yang berhak menerima notifikasi callback.
 */
class TelegramPenerima extends Model
{
    protected $table = 'telegram_penerima';

    protected $fillable = ['chat_id', 'nama', 'username', 'aktif'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'terakhir_kirim_pada' => 'datetime',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Chat id penerima aktif, sebagai array teks.
     *
     * Memulangkan array kosong — bukan melempar — kalau tabelnya belum ada.
     * Fungsi ini dipanggil dari peristiwa penyimpanan CallbackRequest, jadi
     * tabel yang migrasinya belum dijalankan di server akan menggagalkan
     * formulir callback itu sendiri. Pengunjung tidak boleh kehilangan
     * kesempatan dihubungi hanya karena notifikasi internal belum siap.
     *
     * @return array<int, string>
     */
    public static function chatAktif(): array
    {
        try {
            return static::query()->aktif()->pluck('chat_id')->all();
        } catch (\Throwable $e) {
            Log::warning('Gagal membaca daftar penerima Telegram', ['galat' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Apakah chat ini berhak memerintah bot.
     *
     * Dipakai di webhook sebelum perintah apa pun dijalankan. Tanpanya, siapa
     * pun yang menemukan bot ini bisa mengetik /belum dan membaca nama serta
     * nomor seluruh prospek yang belum dihubungi.
     */
    public static function berhak(?string $chatId): bool
    {
        if ($chatId === null || $chatId === '') {
            return false;
        }

        try {
            return static::query()->aktif()->where('chat_id', $chatId)->exists();
        } catch (\Throwable $e) {
            Log::warning('Gagal memeriksa hak penerima Telegram', ['galat' => $e->getMessage()]);

            // Gagal memeriksa berarti TIDAK berhak. Kegagalan pemeriksaan
            // keamanan yang dianggap lolos adalah lubang yang hanya terlihat
            // saat sudah dimanfaatkan.
            return false;
        }
    }

    /**
     * Mencatat bahwa pengiriman ke chat ini berhasil atau gagal.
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
        if ($this->username) {
            return '@'.$this->username;
        }

        return $this->nama ?: 'Chat '.$this->chat_id;
    }
}

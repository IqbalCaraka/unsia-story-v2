<?php

namespace App\Models;

use App\Support\Telepon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Satu nomor HP yang berhak menerima notifikasi callback lewat Telegram.
 *
 * DAFTAR PUTIH, BUKAN KODE BERSAMA.
 *
 * Super Admin mendaftarkan nomornya lebih dulu di panel. Orang yang nomornya
 * tidak ada di sini tidak bisa masuk dengan cara apa pun — tidak ada kode yang
 * bisa diteruskan, difoto, atau tertinggal di layar.
 *
 * Nomornya sendiri dibuktikan oleh Telegram, bukan diketik orangnya. Tombol
 * "Bagikan nomor" di Telegram mengirimkan nomor yang terpasang pada akun itu,
 * dan webhook memeriksa bahwa nomor yang dikirim memang milik pengirimnya —
 * bukan kartu kontak orang lain yang diteruskan.
 */
class TelegramPenerima extends Model
{
    protected $table = 'telegram_penerima';

    protected $fillable = ['nomor', 'chat_id', 'nama', 'username', 'aktif'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'terakhir_kirim_pada' => 'datetime',
        ];
    }

    /**
     * Bentuk baku nomor, sama dengan yang dipakai callback_requests.
     *
     * Diletakkan pada peristiwa saving supaya tidak ada jalan masuk yang bisa
     * melewatinya. Nomor yang tersimpan apa adanya tidak akan pernah cocok
     * dengan yang dikirim Telegram: Super Admin mengetik "0813-3333-1686",
     * Telegram mengirim "6281333331686".
     */
    protected static function booted(): void
    {
        static::saving(function (self $penerima) {
            $baku = Telepon::internasional($penerima->nomor);

            if ($baku !== null) {
                $penerima->nomor = $baku;
            }
        });
    }

    /** Sudah dikonfirmasi pemiliknya — ada chat id untuk dikirimi. */
    public function scopeTerkonfirmasi(Builder $query): Builder
    {
        return $query->whereNotNull('chat_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function terkonfirmasi(): bool
    {
        return $this->chat_id !== null;
    }

    /**
     * Chat id penerima yang aktif DAN sudah dikonfirmasi.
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
            return static::query()->aktif()->terkonfirmasi()->pluck('chat_id')->all();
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
     * nomor telepon seluruh prospek yang belum dihubungi.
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

    /** Baris yang nomornya cocok, apa pun statusnya. */
    public static function cariNomor(?string $nomor): ?self
    {
        $baku = Telepon::internasional($nomor);

        if ($baku === null) {
            return null;
        }

        return static::query()->where('nomor', $baku)->first();
    }

    /** Baris yang dipakai chat ini. */
    public static function cariChat(?string $chatId): ?self
    {
        if ($chatId === null || $chatId === '') {
            return null;
        }

        return static::query()->where('chat_id', $chatId)->first();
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
        return $this->nama ?: $this->nomorRapi();
    }

    /** "0813-3333-1686" dari "6281333331686", untuk dibaca di panel. */
    public function nomorRapi(): string
    {
        $angka = (string) $this->nomor;

        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        }

        return trim(chunk_split($angka, 4, ' '));
    }
}

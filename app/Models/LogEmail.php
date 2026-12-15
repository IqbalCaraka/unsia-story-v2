<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris untuk satu permintaan email.
 *
 * Ditulis sekali, tidak pernah diubah. Yang dicatat adalah permintaannya,
 * termasuk permintaan yang sengaja tidak dilayani — lihat keterangan di
 * migrasinya untuk alasannya.
 */
#[Fillable(['tujuan', 'user_id', 'jenis', 'status', 'keterangan', 'ip'])]
class LogEmail extends Model
{
    protected $table = 'log_email';

    /** Baris log tidak pernah diubah, jadi updated_at tidak dipakai. */
    public const UPDATED_AT = null;

    public const JENIS_PASSWORD_AKUN = 'password-akun';

    /**
     * Dibedakan dari yang di atas supaya terlihat di panel siapa yang memulai.
     * Permintaan mahasiswa sendiri dan pengiriman ulang oleh admin punya arti
     * yang berbeda saat menelusuri keluhan: yang pertama berarti mahasiswanya
     * aktif mencoba, yang kedua berarti kita yang turun tangan.
     */
    public const JENIS_PASSWORD_AKUN_ADMIN = 'password-akun-admin';

    public const STATUS_TERKIRIM = 'terkirim';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_DILEWATI = 'dilewati';

    /**
     * Satu-satunya daftar jenis email yang sah. Sekarang baru satu; menambah
     * jenis baru cukup di sini, tidak perlu migrasi.
     */
    public const JENIS = [
        self::JENIS_PASSWORD_AKUN => 'Password akun (diminta sendiri)',
        self::JENIS_PASSWORD_AKUN_ADMIN => 'Password akun (dikirim admin)',
    ];

    public const STATUS = [
        self::STATUS_TERKIRIM => 'Terkirim',
        self::STATUS_GAGAL => 'Gagal',
        self::STATUS_DILEWATI => 'Dilewati',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * Mencatat satu permintaan.
     *
     * Pencatatan TIDAK BOLEH menggagalkan permintaannya. Kalau tabel ini
     * bermasalah — misalnya migrasinya belum dijalankan di server — mahasiswa
     * tetap harus bisa menerima passwordnya. Karena itu kegagalan menulis di
     * sini ditelan, bukan dilempar ke atas. Nilai null yang dikembalikan
     * adalah tanda bahwa pencatatannya sendiri yang gagal.
     */
    public static function catat(
        string $tujuan,
        string $jenis,
        string $status,
        ?int $userId = null,
        ?string $keterangan = null,
        ?string $ip = null,
    ): ?self {
        try {
            return static::create([
                'tujuan' => $tujuan,
                'user_id' => $userId,
                'jenis' => $jenis,
                'status' => $status,
                'keterangan' => $keterangan,
                'ip' => $ip,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal menulis log email', [
                'tujuan' => $tujuan,
                'status' => $status,
                'galat' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function scopeBerstatus(Builder $query, ?string $status): Builder
    {
        return $query->when(array_key_exists((string) $status, self::STATUS),
            fn ($q) => $q->where('status', $status));
    }
}

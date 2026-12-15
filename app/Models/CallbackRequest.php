<?php

namespace App\Models;

use App\Support\Telepon;
use Illuminate\Database\Eloquent\Model;

class CallbackRequest extends Model
{
    protected $fillable = [
        'nama', 'kontak', 'email', 'tanggal_hubungi', 'waktu_hubungi', 'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_hubungi' => 'date',
        ];
    }

    /**
     * Bentuk baku nomor dan email diisi di sini, bukan di controller.
     *
     * Diletakkan pada peristiwa saving supaya tidak ada jalan masuk yang bisa
     * melewatinya — formulir, impor, perbaikan lewat tinker, semuanya lewat
     * sini. Kalau pengisiannya ditaruh di controller, satu jalur baru yang
     * lupa memanggilnya akan menyimpan baris yang tidak pernah terdeteksi
     * sebagai ganda, tanpa galat apa pun.
     *
     * Sengaja TIDAK masuk $fillable: nilainya selalu diturunkan dari kolom
     * lain, jadi membiarkannya diisi dari luar hanya membuka peluang kedua
     * kolom itu berbeda dari sumbernya.
     */
    protected static function booted(): void
    {
        static::saving(function (self $callback) {
            $callback->kontak_normal = Telepon::internasional($callback->kontak);
            $callback->email_normal = self::bakukanEmail($callback->email)
                // Kolom kontak pada baris lama bisa berisi email, bukan nomor:
                // form di beranda dulu menerima keduanya di satu isian.
                ?? self::bakukanEmail(
                    str_contains((string) $callback->kontak, '@') ? $callback->kontak : null
                );
        });
    }

    /** Huruf kecil dan tanpa spasi tepi, atau null kalau memang kosong. */
    public static function bakukanEmail(?string $email): ?string
    {
        $bersih = trim((string) $email);

        return $bersih === '' ? null : mb_strtolower($bersih);
    }

    /**
     * Apakah nomor ini sudah pernah mengirim permintaan.
     *
     * Dicocokkan pada bentuk bakunya, bukan pada teks aslinya: "0813-3333-1686"
     * dan "+62 813 3333 1686" adalah nomor yang sama, dan pemeriksaan yang
     * bisa dilewati hanya dengan menambah tanda hubung tidak menolak siapa pun.
     *
     * Nomor yang tidak bisa dibakukan dianggap belum pernah ada. Nilai null
     * cocok dengan null di SQL hanya lewat IS NULL, dan menganggap semua baris
     * bernomor rusak sebagai "orang yang sama" akan memblokir orang yang tidak
     * bersalah.
     */
    public static function nomorSudahDipakai(?string $nomor): bool
    {
        $baku = Telepon::internasional($nomor);

        return $baku !== null
            && static::query()->where('kontak_normal', $baku)->exists();
    }

    public static function emailSudahDipakai(?string $email): bool
    {
        $baku = self::bakukanEmail($email);

        return $baku !== null
            && static::query()->where('email_normal', $baku)->exists();
    }

    /**
     * Tautan WhatsApp ke pemohon, atau null kalau `kontak` bukan nomor telepon.
     *
     * Form di beranda menerima nomor MAUPUN email di isian yang sama, jadi
     * nilainya tidak selalu bisa dijadikan tautan. Sebelumnya panel admin
     * membuat tautan untuk apa pun isinya, dengan sekadar membuang non-digit —
     * sehingga sebuah email menghasilkan tautan ke "nomor" yang tersusun dari
     * angka yang kebetulan ada di dalamnya.
     */
    public function tautanWa(): ?string
    {
        return Telepon::tautanWa($this->kontak);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}

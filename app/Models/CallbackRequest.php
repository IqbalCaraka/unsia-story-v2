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
        /*
         | Asal kunjungan — dari iklan mana orang ini datang.
         |
         | DI SINI, BUKAN DI CONTROLLER, dengan alasan yang sama dengan
         | pembakuan dan notifikasi di bawah: ada lebih dari satu jalur yang
         | membuat permintaan callback. Jalur yang lupa mengisinya tidak akan
         | memunculkan galat apa pun — barisnya tersimpan rapi, hanya tanpa
         | asal, dan laporan iklannya diam-diam kehilangan sebagian angkanya.
         |
         | creating, bukan saving: asalnya ditetapkan sekali saat barisnya
         | lahir. Pada saving, setiap perubahan status di panel — "Sudah
         | dihubungi", "Nomor tidak terdaftar" — akan menimpanya dengan asal
         | kunjungan ADMIN yang sedang menekan tombolnya.
         |
         | Yang sudah terisi tidak disentuh: impor dan perbaikan data boleh
         | menetapkannya sendiri.
         */
        static::creating(function (self $callback) {
            $callback->asal_kunjungan ??= \App\Support\AsalKunjungan::label();
        });

        static::saving(function (self $callback) {
            $callback->kontak_normal = Telepon::internasional($callback->kontak);
            $callback->email_normal = self::bakukanEmail($callback->email)
                // Kolom kontak pada baris lama bisa berisi email, bukan nomor:
                // form di beranda dulu menerima keduanya di satu isian.
                ?? self::bakukanEmail(
                    str_contains((string) $callback->kontak, '@') ? $callback->kontak : null
                );
        });

        /*
         | Notifikasi Telegram.
         |
         | DILETAKKAN DI SINI, BUKAN DI CONTROLLER, dengan alasan yang sama
         | dengan pembakuan di atas: ada dua jalur yang membuat permintaan
         | callback — formulir /minta-dihubungi dan endpoint /api/callback —
         | dan jalur ketiga cepat atau lambat akan ditambahkan. Yang lupa
         | memanggil pengirimnya tidak akan memunculkan galat apa pun; ia hanya
         | diam, dan diamnya baru ketahuan saat ada yang mengeluh tidak pernah
         | dihubungi.
         |
         | Seluruh isi pengirimnya menelan galatnya sendiri. Permintaan
         | callback-nya sudah tersimpan pada titik ini, dan kegagalan
         | notifikasi internal tidak boleh memunculkan halaman galat di hadapan
         | calon mahasiswa yang datanya sebenarnya aman.
         */
        static::created(function (self $callback) {
            app(\App\Services\NotifikasiCallback::class)->kirimBaru($callback);
        });
    }

    /**
     * Salinan pesan notifikasi yang sudah terkirim ke Telegram.
     */
    public function pesanTelegram(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TelegramPesanCallback::class);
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

<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Teks terenkripsi di basis data, asli di aplikasi.
 *
 * Dipakai nomor telepon, nomor rekening, nama pemilik rekening, dan catatan
 * log yang memuat ketiganya. "Lunak" karena ia TIDAK memaksa: nilai yang gagal
 * didekripsi dipulangkan apa adanya.
 *
 * Disimpan terenkripsi supaya kebocoran basis data — dump cadangan yang kena
 * akses, phpMyAdmin terbuka, injeksi SQL — tidak langsung memampangkan nomor
 * siapa pun. Dibaca kembali apa adanya oleh aplikasi, jadi tidak ada satu pun
 * tempat yang perlu tahu bahwa kolomnya terenkripsi.
 *
 * KENAPA BUKAN CAST 'encrypted' BAWAAN LARAVEL
 *
 * Cast bawaan melempar DecryptException begitu menemui nilai yang belum
 * terenkripsi. Di sini barisnya sudah terkumpul sejak September dalam bentuk
 * polos, dan hosting yang dipakai TIDAK punya akses Terminal — jadi tidak ada
 * cara menjalankan perintah pengubah massal sebelum kodenya hidup.
 *
 * Satu baris lama yang gagal dibaca akan menjatuhkan seluruh halaman panel,
 * bukan cuma barisnya. Karena itu cast ini memulangkan nilai apa adanya kalau
 * gagal didekripsi: baris lama tetap terbaca, dan ikut terenkripsi begitu
 * disimpan ulang.
 *
 * YANG HILANG: pencarian lewat LIKE di SQL.
 *
 * Enkripsi Laravel memakai IV acak, jadi nomor yang sama menghasilkan
 * ciphertext berbeda tiap kali — tidak ada pola yang bisa dicocokkan SQL.
 * Pemanggilnya harus menyaring di PHP. Itu sebabnya panel Konversi menyaring
 * pencariannya setelah barisnya dibaca, bukan di dalam kueri.
 *
 * PERINGATAN APP_KEY: nilai di .env server adalah satu-satunya kunci. Kalau ia
 * hilang atau berganti, seluruh nomor yang sudah terenkripsi tidak bisa dibaca
 * lagi oleh siapa pun, termasuk oleh pemilik datanya sendiri.
 */
class TerenkripsiLunak implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // Baris lama yang belum sempat terenkripsi. Dipulangkan apa adanya
            // supaya tetap terbaca, bukan menjatuhkan halamannya.
            return $value;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null) {
            return [$key => null];
        }

        return [$key => Crypt::encryptString((string) $value)];
    }
}

<?php

use App\Support\Telepon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bentuk baku nomor dan email, untuk menolak permintaan ganda.
 *
 * Orang menulis nomornya dengan beragam cara — "0813-3333-1686",
 * "+62 813 3333 1686", "62 813 3333 1686". Ketiganya nomor yang sama, tetapi
 * tersimpan sebagai tiga teks berbeda, sehingga mencocokkan kolom `kontak`
 * apa adanya akan melewatkan hampir semua pengulangan. Pemeriksaan ganda yang
 * bisa dilewati hanya dengan menulis nomor dengan tanda hubung bukan
 * pemeriksaan sama sekali.
 *
 * Bentuk bakunya disimpan sebagai kolom tersendiri, bukan dihitung ulang
 * setiap kali memeriksa, karena dua alasan: pencocokannya jadi memakai indeks
 * alih-alih membaca seluruh tabel, dan aturan pembakuannya tetap satu — ada
 * di App\Support\Telepon — bukan ditulis ulang dalam SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('callback_requests', 'kontak_normal')) {
                // 62 + maksimal 13 digit. Diberi indeks biasa, bukan unique:
                // data yang sudah ada belum tentu bersih, dan indeks unique
                // yang gagal dipasang akan menggagalkan seluruh migrasi.
                $table->string('kontak_normal', 20)->nullable()->after('kontak')->index();
            }

            if (! Schema::hasColumn('callback_requests', 'email_normal')) {
                $table->string('email_normal', 100)->nullable()->after('email')->index();
            }
        });

        $this->isiBarisLama();
    }

    /**
     * Membakukan baris yang sudah ada.
     *
     * Tanpa ini, permintaan dari sebelum hari ini tidak akan pernah terdeteksi
     * sebagai ganda — orang yang sama bisa mengirim sekali lagi.
     *
     * Kolom `kontak` pada baris lama bisa berisi email, bukan nomor: form di
     * beranda dulu menerima keduanya di satu isian. Karena itu isinya diperiksa
     * dua kali — sebagai nomor, lalu sebagai email.
     */
    private function isiBarisLama(): void
    {
        DB::table('callback_requests')
            ->select('id', 'kontak', 'email')
            ->orderBy('id')
            ->chunkById(500, function ($baris) {
                foreach ($baris as $b) {
                    $email = trim((string) $b->email);

                    if ($email === '' && str_contains((string) $b->kontak, '@')) {
                        $email = trim((string) $b->kontak);
                    }

                    DB::table('callback_requests')->where('id', $b->id)->update([
                        'kontak_normal' => Telepon::internasional($b->kontak),
                        'email_normal' => $email === '' ? null : mb_strtolower($email),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('callback_requests', function (Blueprint $table) {
            foreach (['kontak_normal', 'email_normal'] as $kolom) {
                if (Schema::hasColumn('callback_requests', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};

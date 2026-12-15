<?php

namespace App\Support;

use App\Mail\PasswordAkunMahasiswa;
use App\Models\LogEmail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Membuat password baru, mengirimkannya, lalu menyimpannya.
 *
 * Dipakai dua pihak: mahasiswa lewat halaman Buat Akun, dan superadmin lewat
 * tombol Kirim Password Baru di panel pengguna. Keduanya memanggil tempat yang
 * sama supaya aturan urutannya tidak sempat berbeda — lihat alasannya di
 * kirim() di bawah.
 */
class PengirimPasswordAwal
{
    /**
     * Mengembalikan password apa adanya kalau berhasil, null kalau gagal.
     *
     * Password aslinya dikembalikan, bukan sekadar true, karena pemanggil dari
     * panel admin perlu menampilkannya sekali ke layar. Yang memanggil dari
     * halaman mahasiswa cukup memeriksa null atau bukan, dan tidak boleh
     * menampilkannya ke mana pun.
     *
     * URUTANNYA PENTING. Emailnya dikirim LEBIH DULU, passwordnya disimpan
     * setelah pengiriman berhasil. Urutan sebaliknya pernah dipakai dan
     * berbahaya: begitu pengiriman gagal, password pengguna sudah terlanjur
     * diganti menjadi nilai acak yang tidak diketahui siapa pun, sehingga
     * akunnya tidak bisa dipakai masuk sama sekali.
     */
    public static function kirim(User $user, string $jenisLog, ?string $ip = null): ?string
    {
        $password = PasswordAwal::buat();

        try {
            // Dikirim langsung, bukan lewat antrean: belum ada worker antrean
            // yang berjalan di server ini, dan email yang tertahan di antrean
            // tidak akan pernah sampai.
            Mail::to($user->email)->send(new PasswordAkunMahasiswa($user, $password));
        } catch (\Throwable $e) {
            // Password lama dibiarkan utuh, jadi pemiliknya masih bisa masuk
            // dengan password sebelumnya kalau ia memang punya.
            Log::error('Gagal mengirim password akun mahasiswa', [
                'user_id' => $user->id,
                'galat' => $e->getMessage(),
            ]);

            LogEmail::catat(
                tujuan: $user->email,
                jenis: $jenisLog,
                status: LogEmail::STATUS_GAGAL,
                userId: $user->id,
                keterangan: $e->getMessage(),
                ip: $ip,
            );

            return null;
        }

        // Penandanya disimpan bersamaan dengan passwordnya, dalam satu
        // penyimpanan. Kalau dipisah menjadi dua save, ada celah sempit saat
        // passwordnya sudah berganti tetapi penandanya belum — dan akun itu
        // akan terhitung "belum pernah dikirimi" padahal sudah.
        $user->forceFill([
            'password' => Hash::make($password),
            'password_dikirim_pada' => now(),
        ])->save();

        // Dicatat SETELAH passwordnya tersimpan, bukan sebelumnya. Kalau
        // penyimpanan itu gagal, penerima memegang password yang tidak
        // berlaku — keadaan yang harus ditangani sendiri, bukan dicatat
        // sebagai pengiriman yang beres.
        LogEmail::catat(
            tujuan: $user->email,
            jenis: $jenisLog,
            status: LogEmail::STATUS_TERKIRIM,
            userId: $user->id,
            ip: $ip,
        );

        return $password;
    }
}

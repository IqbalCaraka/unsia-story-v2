<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogEmail;
use App\Models\User;
use App\Support\PengirimPasswordAwal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Membuatkan password baru untuk seorang pengguna, atas perintah superadmin.
 *
 * KENAPA "BARU", BUKAN "KIRIM ULANG"
 * Password yang sudah pernah dikirim tidak bisa dikirim ulang, sebab yang
 * tersimpan hanyalah hasil pengacakannya (bcrypt) — teks aslinya tidak ada di
 * mana pun. Jadi satu-satunya yang bisa dilakukan adalah membuat yang baru,
 * dan password lama otomatis berhenti berlaku.
 *
 * PASSWORDNYA DITAMPILKAN SEKALI
 * Hasilnya dikembalikan lewat flash session, jadi muncul satu kali di layar
 * lalu hilang begitu halaman dimuat ulang. Ini ada supaya admin tetap bisa
 * menolong saat email mahasiswanya sendiri yang bermasalah — keadaan yang
 * justru paling sering jadi alasan tombol ini ditekan. Yang tidak dilakukan:
 * menyimpannya di basis data, sebab itu berarti siapa pun yang bisa membaca
 * basis data memegang password seluruh penggunanya.
 */
class KirimPasswordController extends Controller
{
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        if (blank($user->email)) {
            return back()->with('error',
                'Akun ini belum punya alamat email, jadi passwordnya tidak bisa dikirim. '
                . 'Isi dulu emailnya lewat tombol Edit.');
        }

        // Akun yang sudah pernah dipakai masuk TETAP boleh dibuatkan password
        // baru dari sini. Itu sengaja berbeda dari halaman Buat Akun, yang
        // menolaknya supaya orang lain tidak bisa mengunci mahasiswa di luar
        // akunnya sendiri. Di sini pelakunya superadmin yang sudah login dan
        // tindakannya tercatat, dan justru akun yang sudah aktiflah yang
        // pemiliknya lupa password.
        $password = PengirimPasswordAwal::kirim(
            $user,
            LogEmail::JENIS_PASSWORD_AKUN_ADMIN,
            $request->ip(),
        );

        if ($password === null) {
            return back()->with('error',
                'Password gagal dikirim. Password lama masih berlaku dan tidak diubah. '
                . 'Alasannya bisa dilihat di menu Log Email.');
        }

        return back()
            ->with('success', 'Password baru sudah dikirim ke ' . $user->email . '.')
            ->with('passwordBaru', $password)
            ->with('passwordBaruUntuk', $user->nama_lengkap ?? $user->name);
    }
}

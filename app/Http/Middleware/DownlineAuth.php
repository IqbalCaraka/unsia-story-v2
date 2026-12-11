<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Siapa pun yang punya kemitraan downline berstatus aktif.
 *
 * Diperiksa lewat baris `downlines`-nya, BUKAN lewat role. Seorang mahasiswa
 * boleh merangkap downline tanpa kehilangan status mahasiswanya, dan ia harus
 * tetap bisa membuka halaman ini.
 *
 * Downline nonaktif sengaja ditolak, bukan dibiarkan melihat halaman kosong:
 * kalau ia masih bisa mendata calon, angkanya akan terus bertambah padahal
 * kemitraannya sudah dihentikan.
 */
class DownlineAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect('/admin/login');
        }

        $user = Auth::user();

        if ($user->downlineAktif()) {
            return $next($request);
        }

        // Punya barisnya tapi sedang dimatikan — beda sebab, beda pesan.
        if ($user->downline) {
            return redirect()->route('profil.edit')->with(
                'error',
                'Status kemitraan downline Anda sedang tidak aktif. Hubungi pengelola untuk mengaktifkannya kembali.'
            );
        }

        // Bukan downline sama sekali. Biasanya karena menekan tautan lama,
        // bukan karena nakal — diarahkan ke tempatnya, bukan dibuntukan 403.
        return redirect()->route($user->isPengelola() ? 'admin.dashboard' : 'profil.edit')
            ->with('error', 'Halaman itu hanya untuk downline.');
    }
}

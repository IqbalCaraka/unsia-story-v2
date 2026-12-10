<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya superadmin. Dipakai untuk:
 *
 * - manajemen pengguna, karena admin biasa tidak boleh membuat, mengubah,
 *   atau menghapus akun siapa pun;
 * - skema downline, karena nominalnya adalah uang yang dijanjikan ke mitra;
 * - pemantauan downline, karena daftarnya memuat nama dan nomor orang yang
 *   belum tentu tahu datanya dipegang siapa saja.
 */
class SuperadminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect('/admin/login');
        }

        if (! Auth::user()->isSuperadmin()) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Halaman itu hanya untuk Super Admin.');
        }

        return $next($request);
    }
}

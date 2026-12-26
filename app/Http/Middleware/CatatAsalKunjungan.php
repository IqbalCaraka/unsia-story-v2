<?php

namespace App\Http\Middleware;

use App\Support\AsalKunjungan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat dari mana pengunjung ini datang, sekali di halaman pertamanya.
 *
 * Dipasang pada seluruh grup `web`, bukan hanya di halaman pendaratan iklan.
 * Iklan boleh mengarah ke halaman mana pun — beranda, prodi, konversi mata
 * kuliah — dan daftar halaman yang boleh menerima iklan adalah daftar yang
 * pasti ketinggalan begitu ada kampanye baru. Pemasangan menyeluruh membuat
 * pertanyaannya tidak pernah muncul.
 *
 * HANYA GET. Parameter kampanye hanya ada pada kunjungan halaman; menjalankan
 * ini pada POST hanya membuat pengiriman formulir ikut menulis ke sesi tanpa
 * pernah mengubah apa pun.
 */
class CatatAsalKunjungan
{
    public function handle(Request $request, Closure $next): Response
    {
        // Permintaan latar — pengambilan aset, pengecekan kesehatan, panggilan
        // AJAX — bukan kedatangan orang. Mencatatnya berarti pengunjung yang
        // datang dari iklan bisa tertimpa oleh permintaan yang dibuat
        // halamannya sendiri sesaat kemudian.
        if (! $request->isMethod('GET') || $request->ajax()) {
            return $next($request);
        }

        if ($request->hasSession()) {
            AsalKunjungan::tangkap($request);
        }

        return $next($request);
    }
}

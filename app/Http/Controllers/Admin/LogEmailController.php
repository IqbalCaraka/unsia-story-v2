<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Riwayat permintaan email.
 *
 * Halaman ini menjawab tiga pertanyaan yang sebelumnya tidak bisa dijawab
 * dari mana pun: permintaannya masuk atau tidak, emailnya terkirim atau
 * tidak, dan kalau tidak — kenapa.
 *
 * Hanya membaca. Tidak ada tombol yang mengubah apa pun di sini, sebab baris
 * log tidak boleh diubah setelah ditulis.
 */
class LogEmailController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');

        // Satu penyaringan dipakai ulang untuk daftar maupun hitungan per
        // status, supaya angka di tab selalu bicara tentang himpunan yang sama
        // dengan daftar di bawahnya.
        $dasar = fn () => LogEmail::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%' . $request->q . '%';
                $q->where(fn ($w) => $w
                    ->where('tujuan', 'like', $cari)
                    ->orWhereHas('user', fn ($u) => $u
                        ->where('nama', 'like', $cari)
                        ->orWhere('name', 'like', $cari)
                        ->orWhere('nim', 'like', $cari)));
            })
            // Rentang tanggal memakai batas hari penuh. Tanpa endOfDay(),
            // menyaring "sampai hari ini" justru membuang kejadian hari ini
            // sendiri, sebab pembandingnya jatuh di pukul 00:00.
            ->when($request->filled('dari'),
                fn ($q) => $q->where('created_at', '>=',
                    Carbon::parse($request->dari)->startOfDay()))
            ->when($request->filled('sampai'),
                fn ($q) => $q->where('created_at', '<=',
                    Carbon::parse($request->sampai)->endOfDay()));

        $logList = $dasar()
            ->with('user')
            ->berstatus($status)
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        // Dihitung sekali dengan pengelompokan, bukan satu query per status.
        $jumlah = $dasar()->selectRaw('status, COUNT(*) AS n')
            ->groupBy('status')->pluck('n', 'status');

        return view('admin.log-email.index', [
            'logList' => $logList,
            'status' => $status,
            'jumlah' => $jumlah,
            'totalSemua' => (int) $jumlah->sum(),
        ]);
    }
}

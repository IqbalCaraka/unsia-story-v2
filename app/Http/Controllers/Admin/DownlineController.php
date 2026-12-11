<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalonMahasiswa;
use App\Models\Downline;
use App\Models\Prodi;
use Illuminate\Http\Request;

/**
 * Pemantauan downline oleh superadmin: performa tiap mitra, dan daftar calon
 * mahasiswa yang mereka data.
 *
 * Hanya membaca. Mengubah skema atau status downline dilakukan di form
 * pengguna, dan mengubah data calon adalah urusan downline-nya sendiri —
 * dipisah supaya tidak ada dua pintu yang mengubah hal yang sama.
 */
class DownlineController extends Controller
{
    /** Performa tiap downline: berapa yang didata, berapa yang jadi, berapa uangnya. */
    public function index(Request $request)
    {
        $downlines = Downline::query()
            // socialMedia ikut dimuat di sini supaya tidak ada satu kueri
            // tambahan untuk tiap baris saat ikonnya digambar.
            ->with(['user', 'skema', 'socialMedia'])
            ->withCount([
                'calonMahasiswa as jumlah_calon',
                'calonMahasiswa as jumlah_berhasil' => fn ($q) => $q->berhasil(),
            ])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('skema_id'), fn ($q) => $q->where('skema_downline_id', $request->skema_id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%'.$request->q.'%';
                $q->where(fn ($sub) => $sub->where('kode_downline', 'like', $cari)
                    ->orWhereHas('user', fn ($u) => $u
                        ->where('nama', 'like', $cari)
                        ->orWhere('name', 'like', $cari)
                        ->orWhere('email', 'like', $cari)));
            })
            ->get()
            // Diurutkan di PHP, bukan di SQL: pendapatan adalah hasil kali
            // jumlah calon dengan tarif skema yang berada di tabel lain, dan
            // mengurutkannya di SQL menuntut join yang menyulitkan pembacaan
            // demi daftar yang jumlahnya puluhan, bukan puluhan ribu.
            ->sortByDesc(fn ($d) => $d->jumlah_calon)
            ->values();

        return view('admin.downline.index', [
            'downlines' => $downlines,
            'skemaList' => \App\Models\SkemaDownline::orderBy('nama')->get(),

            // Ringkasan seluruh program, bukan hanya yang lolos saringan.
            'totalCalon' => CalonMahasiswa::count(),
            // query() dulu, bukan CalonMahasiswa::berhasil(): scope hanya
            // terjangkau lewat builder-nya.
            'totalBerhasil' => CalonMahasiswa::query()->berhasil()->count(),
            // query() dulu, sama seperti di atas: Downline punya method instans
            // aktif() DAN scopeAktif(), dan Downline::aktif() akan terbaca PHP
            // sebagai pemanggilan statis atas method instansnya.
            'totalDownlineAktif' => Downline::query()->aktif()->count(),
        ]);
    }

    /** Seluruh calon mahasiswa dari semua downline. */
    public function calon(Request $request)
    {
        $calon = CalonMahasiswa::query()
            ->with(['downline.user', 'downline.skema', 'prodi'])
            ->when($request->filled('downline_id'), fn ($q) => $q->where('downline_id', $request->downline_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('prodi_id'), fn ($q) => $q->where('prodi_id', $request->prodi_id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%'.$request->q.'%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $cari)
                    ->orWhere('no_hp', 'like', $cari)
                    ->orWhere('email', 'like', $cari)
                    ->orWhere('kode_downline', 'like', $cari));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.downline.calon', [
            'calon' => $calon,
            'prodiList' => Prodi::orderBy('nama_prodi')->get(),
            'downlineList' => Downline::with('user')->get()
                ->sortBy(fn ($d) => $d->user->nama ?? $d->user->name ?? '')
                ->values(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Siapa saja yang sudah mengambil password akunnya, dan siapa yang belum.
 *
 * Panel Pengguna menampilkan datanya, bukan keadaan akunnya. Dari sana tidak
 * terlihat akun mana yang sudah bisa dipakai masuk, sebab kolom password
 * SELALU terisi — akun hasil impor pun punya hash buangan yang tidak cocok
 * dengan password mana pun. Halaman ini membaca dua penanda yang sebenarnya
 * menjawab pertanyaan itu: kapan passwordnya dikirim, dan kapan terakhir
 * pemiliknya masuk.
 */
class StatusAkunController extends Controller
{
    /**
     * Keadaan yang bisa disaring.
     *
     * "Sudah login" sengaja berdiri sendiri, bukan digabung ke "sudah
     * dikirim". Akun yang pernah masuk pasti pernah menerima password, tetapi
     * kalau itu terjadi sebelum pencatatan dimulai, tanggal kirimnya tidak
     * ada. Menggabungkannya akan membuat halaman ini mengarang tanggal yang
     * tidak pernah tercatat.
     */
    public const KEADAAN = [
        'sudah_dikirim' => 'Sudah dikirimi password',
        'sudah_login' => 'Sudah pernah masuk',
        'belum' => 'Belum ada tanda',
        'tanpa_email' => 'Tanpa alamat email',
    ];

    public function index(Request $request)
    {
        $keadaan = $request->input('keadaan');

        $dasar = fn () => User::query()
            ->where('role', 'mahasiswa')
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%' . $request->q . '%';
                $q->where(fn ($w) => $w
                    ->where('nama', 'like', $cari)
                    ->orWhere('name', 'like', $cari)
                    ->orWhere('nim', 'like', $cari)
                    ->orWhere('email', 'like', $cari));
            });

        $jumlah = [
            'semua' => (clone $dasar())->count(),
            'sudah_dikirim' => $this->saring($dasar(), 'sudah_dikirim')->count(),
            'sudah_login' => $this->saring($dasar(), 'sudah_login')->count(),
            'belum' => $this->saring($dasar(), 'belum')->count(),
            'tanpa_email' => $this->saring($dasar(), 'tanpa_email')->count(),
        ];

        $daftar = $this->saring($dasar(), $keadaan)
            ->with('prodi')
            ->orderByRaw('password_dikirim_pada IS NULL DESC')
            ->orderByDesc('password_dikirim_pada')
            ->orderBy('nama')
            ->paginate(50)
            ->withQueryString();

        return view('admin.status-akun.index', [
            'daftar' => $daftar,
            'keadaan' => $keadaan,
            'jumlah' => $jumlah,
        ]);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function saring($query, ?string $keadaan)
    {
        return match ($keadaan) {
            'sudah_dikirim' => $query->whereNotNull('password_dikirim_pada'),

            'sudah_login' => $query->whereNotNull('terakhir_login_pada'),

            // "Belum ada tanda" bukan berarti pasti belum pernah menerima.
            // Pengiriman sebelum kolom penandanya ada tidak meninggalkan
            // jejak, jadi yang bisa dipastikan hanyalah: tidak tercatat
            // pernah dikirim, dan tidak pernah berhasil masuk.
            'belum' => $query->whereNull('password_dikirim_pada')
                ->whereNull('terakhir_login_pada')
                ->whereNotNull('email')
                ->where('email', '!=', ''),

            // Akun ini tidak bisa dikirimi password sama sekali. Dipisah
            // supaya tidak tercampur dengan yang sekadar belum mengambil —
            // keduanya butuh tindakan yang berbeda.
            'tanpa_email' => $query->where(fn ($q) => $q
                ->whereNull('email')->orWhere('email', '')),

            default => $query,
        };
    }
}

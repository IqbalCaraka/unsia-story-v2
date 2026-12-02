<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogCashback;
use App\Models\TahunAjar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Riwayat seluruh peristiwa cashback, untuk ditelusuri.
 *
 * Panel /admin/cashback hanya menampilkan KEADAAN TERAKHIR tiap pengajuan,
 * dikelompokkan per status. Pertanyaan audit tidak bisa dijawab dari situ:
 * pengajuan yang ditolak lalu diajukan ulang hanya terlihat sebagai pengajuan
 * baru, siapa yang memutuskan apa tidak tercantum, dan jumlah uang yang sudah
 * keluar harus dijumlah sendiri.
 *
 * Halaman ini membaca tabel log — satu baris per peristiwa, tidak pernah
 * diubah setelah ditulis — dan menjumlahkan dananya menurut penyaringan yang
 * sedang dipakai.
 */
class CashbackLogController extends Controller
{
    public function index(Request $request)
    {
        $aksi = $request->input('aksi');
        $periode = $request->input('tahun_ajar_id');

        // Satu penyaringan dipakai ulang untuk daftar, hitungan per aksi, dan
        // total rupiahnya — supaya angka ringkasan selalu bicara tentang
        // himpunan yang sama dengan daftar di bawahnya.
        $dasar = fn () => LogCashback::query()
            ->when($periode, fn ($q) => $q->whereHas('pengajuan',
                fn ($p) => $p->where('tahun_ajar_id', $periode)))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%' . $request->q . '%';
                $q->whereHas('pengajuan.user', fn ($u) => $u
                    ->where('nama', 'like', $cari)
                    ->orWhere('name', 'like', $cari)
                    ->orWhere('nim', 'like', $cari));
            })
            // Rentang tanggal memakai batas hari penuh. Tanpa endOfDay(),
            // menyaring "sampai hari ini" justru membuang peristiwa hari ini
            // sendiri, sebab pembandingnya jatuh di pukul 00:00.
            ->when($request->filled('dari'),
                fn ($q) => $q->where('created_at', '>=',
                    \Illuminate\Support\Carbon::parse($request->dari)->startOfDay()))
            ->when($request->filled('sampai'),
                fn ($q) => $q->where('created_at', '<=',
                    \Illuminate\Support\Carbon::parse($request->sampai)->endOfDay()));

        $logList = $dasar()
            ->with(['pelaku', 'pengajuan.user.prodi', 'pengajuan.tahunAjar'])
            ->when(array_key_exists($aksi, LogCashback::AKSI),
                fn ($q) => $q->where('aksi', $aksi))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        // Jumlah per aksi, untuk tab penyaring. Dihitung sekali dengan
        // pengelompokan, bukan satu query per aksi.
        $jumlah = $dasar()->selectRaw('aksi, COUNT(*) AS n')
            ->groupBy('aksi')->pluck('n', 'aksi');

        return view('admin.cashback.log', [
            'logList' => $logList,
            'aksi' => $aksi,
            'periode' => $periode,
            'periodeList' => TahunAjar::whereHas('pengajuanCashback')
                ->orderByDesc('tahun_ajar')->orderBy('ganjil_genap')->get(),
            'jumlah' => $jumlah,
            'totalSemua' => (int) $jumlah->sum(),
            'uangKeluar' => $this->uangKeluar($dasar()),
        ]);
    }

    /**
     * Total dana yang sudah keluar dalam penyaringan ini.
     *
     * Dihitung dari peristiwa "dibayar", bukan dari status pengajuan yang
     * sekarang. Status hanya menyimpan keadaan terakhir, sehingga menghitung
     * dari sana akan melewatkan pembayaran yang statusnya kemudian berubah —
     * padahal uangnya sudah berpindah dan harus tetap terhitung.
     *
     * Dijumlah per pengajuan, bukan per baris log: kalau suatu pengajuan
     * sampai punya dua peristiwa "dibayar", uangnya tetap keluar sekali, dan
     * menjumlah per baris akan melaporkan pengeluaran yang tidak pernah
     * terjadi.
     *
     * Yang menjamin hal itu adalah whereIn di bawah — ia mencocokkan tiap
     * baris pengajuan sekali, berapa kali pun id-nya muncul di daftar.
     * distinct() hanya memperkecil daftar id yang diambil, dan tidak
     * menentukan hasilnya.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    private function uangKeluar($query): float
    {
        $idPengajuan = $query->where('aksi', 'dibayar')
            ->distinct()
            ->pluck('pengajuan_cashback_id');

        return (float) \App\Models\PengajuanCashback::whereIn('id', $idPengajuan)->sum('jumlah');
    }

    /**
     * Berkas bukti yang berlaku pada satu peristiwa.
     *
     * Dilayani dari baris lognya, bukan dari pengajuannya, supaya bukti yang
     * sudah diganti tetap bisa dibuka — itulah justru berkas yang paling perlu
     * diperiksa kalau penggantiannya yang dipersoalkan.
     */
    public function bukti(Request $request, LogCashback $log): StreamedResponse
    {
        abort_unless($log->buktiAda(), 404);

        $disk = Storage::disk('local');

        return $request->boolean('unduh')
            ? $disk->download($log->bukti_path, $log->bukti_nama)
            : $disk->response($log->bukti_path, $log->bukti_nama);
    }
}

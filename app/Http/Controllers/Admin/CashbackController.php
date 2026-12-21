<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogCashback;
use App\Models\PengajuanCashback;
use App\Models\TahunAjar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashbackController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'menunggu');
        $periode = $request->input('tahun_ajar_id');

        // Dipakai ulang untuk daftar, hitungan tab, dan total rupiah, supaya
        // semuanya bicara tentang periode yang sama saat difilter.
        $dasar = fn () => PengajuanCashback::query()
            ->when($periode, fn ($q) => $q->where('tahun_ajar_id', $periode))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = '%' . $request->q . '%';
                $q->whereHas('user', fn ($u) => $u->where('nama', 'like', $cari)
                    ->orWhere('name', 'like', $cari)
                    ->orWhere('nim', 'like', $cari));
            });

        $pengajuanList = $dasar()
            ->with(['user.prodi', 'tahunAjar', 'verifikator', 'pembayar'])
            ->when(in_array($status, ['menunggu', 'diverifikasi', 'dibayar', 'ditolak'], true),
                fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.cashback.index', [
            'pengajuanList' => $pengajuanList,
            'status' => $status,
            'periode' => $periode,
            // Hanya periode yang benar-benar punya pengajuan, biar dropdownnya tidak penuh pilihan kosong.
            'periodeList' => TahunAjar::whereHas('pengajuanCashback')
                ->orderByDesc('tahun_ajar')->orderBy('ganjil_genap')->get(),
            'jumlah' => [
                'menunggu' => $dasar()->where('status', 'menunggu')->count(),
                'diverifikasi' => $dasar()->where('status', 'diverifikasi')->count(),
                'dibayar' => $dasar()->where('status', 'dibayar')->count(),
                'ditolak' => $dasar()->where('status', 'ditolak')->count(),
            ],
            'totalDibayar' => (float) $dasar()->where('status', 'dibayar')->sum('jumlah'),
            'totalTerutang' => (float) $dasar()->whereIn('status', ['menunggu', 'diverifikasi'])->sum('jumlah'),
            'corong' => $this->corong($periode ? (int) $periode : null),
            // Dihitung dari SELURUH tabel, bukan dari yang sedang tersaring:
            // data polos yang tersembunyi di periode lain tetap perlu diketahui.
            'dataPolos' => $this->hitungDataPolos(),
        ]);
    }

    /**
     * Berapa baris yang nomor, nama, atau catatannya masih tersimpan polos.
     *
     * Dibaca satu per satu lewat model, bukan dengan kueri: yang membedakan
     * polos dari terenkripsi adalah berhasil-tidaknya dekripsi, dan itu hanya
     * bisa dicoba di PHP dengan kunci aplikasi.
     *
     * @return array{pengajuan: int, log: int, total: int}
     */
    private function hitungDataPolos(): array
    {
        $pengajuan = PengajuanCashback::query()->get(['id', 'nomor', 'atas_nama'])
            ->filter(fn (PengajuanCashback $p) => $p->adaTeksPolos())
            ->count();

        $log = LogCashback::query()->get(['id', 'catatan'])
            ->filter(fn (LogCashback $l) => $l->adaTeksPolos())
            ->count();

        return ['pengajuan' => $pengajuan, 'log' => $log, 'total' => $pengajuan + $log];
    }

    /**
     * Mengenkripsi data cashback yang masih tersimpan polos.
     *
     * DIJALANKAN DARI PANEL, bukan perintah artisan: hosting yang dipakai tidak
     * punya akses Terminal. Tanpa tombol ini, 49 nomor rekening dan 98 catatan
     * log yang sudah ada akan selamanya tersimpan polos — dan enkripsi yang
     * hanya berlaku untuk data baru tidak melindungi apa pun yang sudah ada.
     *
     * KEDUA TABEL dikerjakan sekaligus, bukan dipisah dua tombol. Catatan log
     * dirangkai dari nomor rekening dan nama pemiliknya, jadi mengenkripsi
     * salah satunya saja tidak menutup apa pun: nomornya tetap terbaca utuh di
     * tabel yang lain.
     */
    public function enkripsiDataLama(Request $request)
    {
        $jumlah = ['pengajuan' => 0, 'log' => 0];

        // chunkById, bukan get(): jumlah barisnya akan terus bertambah seiring
        // waktu, dan membaca seluruh tabel sekaligus di hosting bersama bisa
        // kehabisan memori.
        PengajuanCashback::query()->chunkById(200, function ($baris) use (&$jumlah) {
            foreach ($baris as $pengajuan) {
                if ($pengajuan->enkripsiTeksPolos()) {
                    $jumlah['pengajuan']++;
                }
            }
        });

        LogCashback::query()->chunkById(200, function ($baris) use (&$jumlah) {
            foreach ($baris as $log) {
                if ($log->enkripsiTeksPolos()) {
                    $jumlah['log']++;
                }
            }
        });

        $total = $jumlah['pengajuan'] + $jumlah['log'];

        return redirect()->route('admin.cashback.index', $request->only(['status', 'tahun_ajar_id', 'q', 'page']))
            ->with('success', $total > 0
                ? "{$jumlah['pengajuan']} pengajuan dan {$jumlah['log']} catatan log berhasil dienkripsi."
                : 'Tidak ada data polos yang tersisa — semuanya sudah terenkripsi.');
    }

    /**
     * Perjalanan mahasiswa sampai mengajukan cashback, dan hasil pengajuannya.
     *
     * Daftar di halaman ini hanya memperlihatkan yang sudah mengajukan.
     * Pertanyaan yang tidak terjawab dari sana justru yang paling berguna:
     * dari seluruh mahasiswa, berapa yang akunnya benar-benar dipakai, dan
     * dari yang dipakai itu berapa yang belum mengajukan — merekalah yang
     * masih bisa dikejar.
     *
     * Mengikuti pilihan PERIODE, tetapi tidak mengikuti kotak pencarian.
     * Pencarian menyaring satu orang, dan angka menyeluruh tentang satu orang
     * tidak ada artinya.
     */
    private function corong(?int $periode): array
    {
        $mahasiswa = fn () => User::query()->where('role', 'mahasiswa');

        // Penyaring periode dipakai di dalam whereHas, bukan di luar: yang
        // dibatasi periodenya adalah pengajuannya, bukan mahasiswanya.
        $padaPeriode = fn ($q) => $q->when($periode, fn ($p) => $p->where('tahun_ajar_id', $periode));

        $total = $mahasiswa()->count();
        $pernahLogin = $mahasiswa()->whereNotNull('terakhir_login_pada')->count();
        $mengajukan = $mahasiswa()->whereHas('pengajuanCashback', $padaPeriode)->count();

        $loginDanMengajukan = $mahasiswa()
            ->whereNotNull('terakhir_login_pada')
            ->whereHas('pengajuanCashback', $padaPeriode)
            ->count();

        $loginBelumMengajukan = $mahasiswa()
            ->whereNotNull('terakhir_login_pada')
            ->whereDoesntHave('pengajuanCashback', $padaPeriode)
            ->count();

        $pengajuan = fn () => PengajuanCashback::query()
            ->when($periode, fn ($q) => $q->where('tahun_ajar_id', $periode));

        $pengajuanTotal = $pengajuan()->count();

        return [
            'total_mahasiswa' => $total,
            'pernah_login' => $pernahLogin,
            'belum_login' => $total - $pernahLogin,
            'mengajukan' => $mengajukan,
            'login_dan_mengajukan' => $loginDanMengajukan,
            'login_belum_mengajukan' => $loginBelumMengajukan,

            // Mahasiswa yang punya pengajuan tetapi tidak bertanda pernah
            // masuk. Mustahil secara alur — mengajukan hanya bisa dari dalam
            // akun — jadi ini pasti pengajuan dari sebelum penanda waktu masuk
            // dipasang pada 27 November 2026. Dimunculkan supaya selisih antara
            // "mengajukan" dan "login & mengajukan" tidak terbaca sebagai
            // kesalahan hitung.
            'mengajukan_tanpa_tanda_login' => $mengajukan - $loginDanMengajukan,

            'pengajuan_total' => $pengajuanTotal,
            'pengajuan_dibayar' => $pengajuan()->where('status', 'dibayar')->count(),
            'pengajuan_siap_bayar' => $pengajuan()->where('status', 'diverifikasi')->count(),
            'pengajuan_menunggu' => $pengajuan()->where('status', 'menunggu')->count(),
            'pengajuan_ditolak' => $pengajuan()->where('status', 'ditolak')->count(),
        ];
    }

    /**
     * Validasi sekaligus pencatatan pembayaran, dalam satu langkah.
     *
     * Sebelumnya terbagi dua: verifikasi data rekening dulu, lalu unggah bukti
     * di langkah terpisah. Dalam praktiknya admin mentransfer uangnya lebih
     * dulu baru membuka panel, sehingga langkah pertama hanya menambah klik
     * tanpa menghasilkan keputusan apa pun.
     *
     * Pengajuan berstatus "diverifikasi" tetap dilayani di sini, karena
     * sebagian sudah terlanjur melewati langkah pertama sebelum alurnya
     * disederhanakan.
     */
    public function bayar(Request $request, PengajuanCashback $cashback)
    {
        if (! $cashback->isMenunggu() && ! $cashback->isDiverifikasi()) {
            return back()->with('error', 'Pengajuan ini sudah selesai diproses.');
        }

        $validated = $request->validate([
            'bukti' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:4096'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ], [
            'bukti.required' => 'Bukti pembayaran wajib dilampirkan.',
        ], [
            'bukti' => 'bukti pembayaran',
        ]);

        $berkas = $validated['bukti'];
        $namaSimpan = $this->namaBerkasBukti($cashback, $berkas);

        // Disk private: bukti transfer tidak boleh bisa ditebak lewat URL publik.
        $path = $berkas->storeAs('bukti-cashback', $namaSimpan, 'local');

        $statusLama = $cashback->status;

        $cashback->update([
            'status' => 'dibayar',
            'bukti_path' => $path,
            'bukti_nama' => $berkas->getClientOriginalName(),
            'catatan_admin' => $validated['catatan_admin'] ?? $cashback->catatan_admin,
            // Kalau pengajuan ini belum pernah melewati langkah verifikasi,
            // jejak pemeriksanya diisi sekalian: dalam alur satu langkah,
            // orang dan waktunya memang sama.
            'diverifikasi_oleh' => $cashback->diverifikasi_oleh ?? auth()->id(),
            'diverifikasi_pada' => $cashback->diverifikasi_pada ?? now(),
            'dibayar_oleh' => auth()->id(),
            'dibayar_pada' => now(),
        ]);

        LogCashback::catat(
            $cashback, 'dibayar', auth()->id(), $statusLama, 'dibayar',
            'Bukti: ' . $berkas->getClientOriginalName()
                . ($validated['catatan_admin'] ?? null ? ' — ' . $validated['catatan_admin'] : ''),
            // Buktinya ditunjuk dari barisnya sendiri, bukan hanya dari
            // pengajuannya: kalau nanti diganti, yang ini tetap bisa dibuka.
            $path, $berkas->getClientOriginalName(),
        );

        return back()->with('success',
            "Cashback {$cashback->jumlah_rupiah} untuk {$cashback->user->nama} divalidasi dan ditandai sudah dibayar.");
    }

    public function tolak(Request $request, PengajuanCashback $cashback)
    {
        if ($cashback->isDibayar() || $cashback->status === 'ditolak') {
            return back()->with('error', 'Pengajuan ini sudah selesai diproses.');
        }

        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:500'],
        ], [
            'catatan_admin.required' => 'Tuliskan alasan penolakan agar mahasiswa tahu penyebabnya.',
        ], [
            'catatan_admin' => 'alasan penolakan',
        ]);

        $statusLama = $cashback->status;

        $cashback->update([
            'status' => 'ditolak',
            'catatan_admin' => $validated['catatan_admin'],
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
        ]);

        LogCashback::catat(
            $cashback, 'ditolak', auth()->id(), $statusLama, 'ditolak',
            $validated['catatan_admin'],
        );

        return back()->with('success', 'Pengajuan ditolak. Mahasiswa bisa mengajukan ulang untuk periode itu.');
    }

    /**
     * Nama berkas bukti yang disimpan di disk.
     *
     * Memakai angka acak, bukan time() saja. Dengan time(), mengganti bukti
     * dalam detik yang sama dengan unggahan sebelumnya menghasilkan nama yang
     * persis sama — berkas lama tertimpa, lalu dihapus sebagai "berkas lama",
     * dan pengajuan itu berakhir tanpa bukti sama sekali.
     */
    private function namaBerkasBukti(PengajuanCashback $cashback, UploadedFile $berkas): string
    {
        return 'cashback-' . $cashback->id . '-' . now()->format('YmdHis')
            . '-' . Str::lower(Str::random(6))
            . '.' . $berkas->getClientOriginalExtension();
    }

    /**
     * Ditampilkan langsung di peramban, bukan dipaksa terunduh.
     *
     * Sebelumnya tombol "Bukti" selalu mengunduh berkasnya. Admin yang hanya
     * ingin memastikan bukti mana yang terlampir jadi harus membuka folder
     * unduhan, dan tiap kali memeriksa meninggalkan satu salinan lagi di sana.
     *
     * Dengan ?unduh=1 berkasnya tetap bisa disimpan.
     */
    public function bukti(Request $request, PengajuanCashback $cashback): StreamedResponse
    {
        abort_unless($cashback->bukti_path && Storage::disk('local')->exists($cashback->bukti_path), 404);

        $disk = Storage::disk('local');

        return $request->boolean('unduh')
            ? $disk->download($cashback->bukti_path, $cashback->bukti_nama)
            : $disk->response($cashback->bukti_path, $cashback->bukti_nama);
    }

    /**
     * Mengganti bukti pembayaran yang terlanjur salah unggah.
     *
     * Tanpa ini, satu-satunya cara memperbaiki berkas yang keliru adalah
     * mengutak-atik basis data langsung — dan salah unggah itu wajar terjadi,
     * apalagi saat memvalidasi banyak pengajuan berturut-turut.
     *
     * Statusnya tidak diubah: pembayarannya memang sudah terjadi, yang keliru
     * hanya berkas buktinya.
     */
    public function gantiBukti(Request $request, PengajuanCashback $cashback)
    {
        if (! $cashback->isDibayar()) {
            return back()->with('error',
                'Bukti hanya bisa diganti pada pengajuan yang sudah ditandai dibayar.');
        }

        $validated = $request->validate([
            'bukti' => ['required', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:4096'],
            // Wajib: penggantian bukti mengubah catatan pembayaran yang sudah
            // dianggap selesai, jadi alasannya harus tercatat — kalau tidak,
            // yang membacanya nanti hanya melihat berkasnya berganti entah
            // kenapa.
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'bukti.required' => 'Pilih berkas bukti penggantinya.',
            'alasan.required' => 'Tulis alasan penggantian bukti.',
        ], [
            'bukti' => 'bukti pembayaran',
            'alasan' => 'alasan penggantian',
        ]);

        $lama = $cashback->bukti_nama;

        $berkas = $validated['bukti'];
        $namaSimpan = $this->namaBerkasBukti($cashback, $berkas);
        $path = $berkas->storeAs('bukti-cashback', $namaSimpan, 'local');

        $cashback->update([
            'bukti_path' => $path,
            'bukti_nama' => $berkas->getClientOriginalName(),
        ]);

        // Berkas lamanya TIDAK dihapus, dan itu disengaja.
        //
        // Sebelumnya ia dihapus setelah penggantinya tersimpan. Akibatnya,
        // justru berkas yang paling ingin diperiksa saat ada sengketa — bukti
        // yang semula dilampirkan — tidak ada lagi. Lognya menyebutkan nama
        // berkasnya, tetapi nama tanpa berkasnya bukan bukti apa pun, dan
        // seorang admin yang mengganti bukti asli dengan bukti lain tidak akan
        // meninggalkan jejak yang bisa dibantah.
        //
        // Berkas lamanya tetap ditunjuk oleh baris log peristiwa sebelumnya,
        // jadi ia tidak menjadi berkas yatim di disk.

        LogCashback::catat(
            $cashback, 'bukti_diganti', auth()->id(), 'dibayar', 'dibayar',
            'Bukti diganti dari "' . $lama . '" menjadi "' . $berkas->getClientOriginalName()
                . '" — ' . $validated['alasan'],
            $path, $berkas->getClientOriginalName(),
        );

        return back()->with('success', 'Bukti pembayaran berhasil diganti.');
    }
}

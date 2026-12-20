<?php

namespace App\Http\Controllers;

use App\Models\TahunAjar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class PageController extends Controller
{
    public function index()
    {
        return view('pages.index');
    }

    public function about()
    {
        return view('pages.about');
    }

    public function referral()
    {
        return view('pages.referral');
    }

    /**
     * Halaman kode referral khusus ASN, TNI, dan Polri.
     *
     * Dipisah dari halaman referral umum karena yang dicari audiens ini
     * berbeda: bukan "berapa potongannya", melainkan "apakah ijazahnya bisa
     * dipakai untuk kenaikan pangkat, dan bagaimana mengurus izin belajarnya".
     */
    public function referralTubel()
    {
        return view('pages.referral-tubel');
    }

    /**
     * Halaman program Bantuan Pendidikan — UNSIA Story Support.
     *
     * Seluruh isinya dibaca dari config/bantuan.php, yang disalin dari berkas
     * FAQ final milik pemilik situs. Dengan begitu jawaban di halaman ini dan
     * jawaban yang diberikan tim lewat WhatsApp berasal dari satu sumber, dan
     * tidak bisa menyimpang diam-diam.
     */
    public function bantuanPendidikan()
    {
        $faq = collect(config('bantuan.faq', []))->groupBy('kelompok');

        return view('pages.bantuan-pendidikan', [
            'program' => config('bantuan'),
            'faqPerKelompok' => $faq,
        ]);
    }

    public function faq()
    {
        return view('pages.faq');
    }

    /**
     * Halaman baca brosur.
     *
     * Dulu tombol brosur mengunduh berkasnya langsung. Pengunjung yang sekadar
     * ingin melihat isinya terpaksa mengunduh 1,4 MB lebih dulu, lalu membukanya
     * di aplikasi lain — dan di ponsel itu berarti meninggalkan situs ini sama
     * sekali. Halaman ini membiarkan brosurnya dibaca di tempat, dengan tombol
     * unduh tetap tersedia bagi yang memang mau menyimpannya.
     *
     * Keberadaan berkasnya diperiksa di sini, bukan dibiarkan ketahuan sendiri
     * di peramban: brosur yang namanya berubah akan menghasilkan penampil kosong
     * tanpa penjelasan apa pun, dan tidak ada yang melaporkan halaman yang
     * "cuma tidak memuat".
     */
    public function brosur()
    {
        return view('pages.brosur', [
            'adaBerkas' => is_file(public_path(config('brosur.berkas'))),
        ]);
    }

    /**
     * Kalender akademik, diambil dari tahun ajar yang kalendernya ditayangkan.
     *
     * Berkasnya diperiksa ada atau tidak di sini, bukan dipercaya dari isi
     * kolomnya: berkas bisa terhapus saat bersih-bersih folder atau tidak ikut
     * terbawa saat pindah hosting, sementara barisnya tetap menunjuk ke sana —
     * dan hasilnya halaman yang kosong tanpa penjelasan.
     *
     * Yang terbaru ditampilkan di penampil, sisanya cukup sebagai tautan unduh.
     * Merender beberapa PDF sekaligus membuat ponsel kelas bawah membeku, dan
     * yang dicari orang hampir selalu kalender periode berjalan.
     */
    public function kalenderAkademik()
    {
        $kalender = TahunAjar::where('kalender_aktif', true)
            ->whereNotNull('kalender')
            ->orderByDesc('tahun_ajar')
            ->orderBy('ganjil_genap')
            ->get()
            ->filter(fn (TahunAjar $ta) => $ta->punyaKalender())
            ->values();

        return view('pages.kalender-akademik', [
            'terbaru' => $kalender->first(),
            'lainnya' => $kalender->slice(1)->values(),
        ]);
    }

    /**
     * Kebijakan privasi.
     *
     * Tanggal berlakunya dikirim dari sini, bukan ditulis di dalam Blade,
     * supaya ia sungguh-sungguh menandai kapan isinya terakhir berubah —
     * tanggal yang dihitung now() akan bergeser sendiri tiap hari dan membuat
     * dokumen ini selalu tampak baru diperbarui padahal tidak.
     */
    public function kebijakanPrivasi()
    {
        return view('pages.kebijakan-privasi', [
            'berlakuSejak' => '1 Desember 2026',
        ]);
    }

    public function prodi(string $slug)
    {
        $viewName = 'pages.prodi.' . $slug;

        if (!View::exists($viewName)) {
            abort(404);
        }

        return view($viewName);
    }
}

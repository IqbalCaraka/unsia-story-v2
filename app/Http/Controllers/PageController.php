<?php

namespace App\Http\Controllers;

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

    public function faq()
    {
        return view('pages.faq');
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

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallbackRequest;
use App\Models\TelegramPenerima;
use App\Services\Telegram;

/**
 * Pengaturan notifikasi callback lewat Telegram.
 *
 * KHUSUS SUPER ADMIN. Halaman ini memperlihatkan kode pendaftaran, dan kode itu
 * adalah satu-satunya yang berdiri antara orang asing dan daftar nama beserta
 * nomor telepon seluruh prospek.
 */
class TelegramController extends Controller
{
    public function __construct(private Telegram $telegram) {}

    public function index()
    {
        return view('admin.telegram.index', [
            'siap' => $this->telegram->siap(),
            'adaToken' => $this->telegram->token() !== null,
            'aktif' => (bool) config('telegram.aktif', true),
            'kode' => $this->telegram->kodeDaftar(),
            'penerima' => TelegramPenerima::query()->orderByDesc('aktif')->latest()->get(),
            'bot' => $this->telegram->token() ? $this->telegram->infoBot() : [],
            'webhook' => $this->telegram->token() ? $this->telegram->infoWebhook() : [],
            'urlWebhook' => route('telegram.webhook'),
            'belum' => CallbackRequest::query()->where('status', 'pending')->count(),
        ]);
    }

    /**
     * Memberi tahu Telegram ke mana harus mengirim pembaruan.
     *
     * Dikerjakan lewat tombol, sebab server ini tidak punya Terminal untuk
     * menjalankan perintah artisan. Perlu diulang kalau alamat situs atau
     * APP_KEY berganti — rahasia webhook-nya diturunkan dari APP_KEY.
     */
    public function pasangWebhook()
    {
        if ($this->telegram->token() === null) {
            return back()->with('error', 'Token bot belum diisi di .env.');
        }

        $url = route('telegram.webhook');

        if (! str_starts_with($url, 'https://')) {
            // Telegram menolak webhook yang bukan HTTPS. Ditahan di sini supaya
            // pesannya menyebut sebabnya, bukan sekadar "gagal" dari Telegram.
            return back()->with('error',
                'Telegram hanya menerima alamat HTTPS. Alamat sekarang: '.$url
                .' — periksa APP_URL di .env.');
        }

        $hasil = $this->telegram->pasangWebhook($url);

        if ($hasil === []) {
            return back()->with('error',
                'Telegram menolak pemasangan webhook. Periksa log aplikasi untuk alasannya.');
        }

        return back()->with('success', 'Webhook terpasang ke '.$url);
    }

    /**
     * Mengirim satu pesan uji ke seluruh penerima aktif.
     *
     * Ada supaya pemasangannya bisa dibuktikan tanpa menunggu ada pengunjung
     * yang benar-benar mengisi formulir.
     */
    public function tes()
    {
        $chat = TelegramPenerima::chatAktif();

        if ($chat === []) {
            return back()->with('error',
                'Belum ada penerima aktif. Daftarkan dulu lewat bot dengan /daftar.');
        }

        $berhasil = 0;

        foreach ($chat as $chatId) {
            $kirim = $this->telegram->kirim($chatId,
                "🧪 <b>Pesan uji</b>\n\n"
                ."Kalau pesan ini sampai, notifikasi callback sudah bisa dikirim ke sini.\n\n"
                .'Coba juga perintah /belum untuk melihat antreannya.');

            TelegramPenerima::catatHasil($chatId, $kirim === null ? 'Pesan uji gagal' : null);

            $berhasil += $kirim !== null ? 1 : 0;
        }

        $jumlah = count($chat);

        return $berhasil === $jumlah
            ? back()->with('success', "Pesan uji terkirim ke {$jumlah} penerima.")
            : back()->with('warning',
                "Terkirim ke {$berhasil} dari {$jumlah} penerima. "
                .'Yang gagal ditandai di daftar di bawah.');
    }

    public function ubahAktif(TelegramPenerima $penerima)
    {
        $penerima->update(['aktif' => ! $penerima->aktif]);

        return back()->with('success', $penerima->aktif
            ? $penerima->label().' diaktifkan.'
            : $penerima->label().' dinonaktifkan.');
    }

    /**
     * Menghapus penerima dari daftar.
     *
     * Berbeda dari menonaktifkan: yang dihapus bisa mendaftar lagi sendiri
     * selama ia masih tahu kodenya. Untuk mencabut akses seseorang yang masih
     * memegang kodenya, yang benar adalah menonaktifkannya.
     */
    public function hapus(TelegramPenerima $penerima)
    {
        $label = $penerima->label();
        $penerima->delete();

        return back()->with('success', $label.' dihapus dari daftar penerima.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallbackRequest;
use App\Models\TelegramGrup;
use App\Services\Telegram;

/**
 * Pengaturan notifikasi callback lewat Telegram.
 *
 * KHUSUS SUPER ADMIN. Di sinilah grup penerimanya disetujui, dan persetujuan
 * itulah yang berdiri antara orang asing dan nama beserta nomor telepon
 * seluruh prospek. Botnya publik dan username-nya mudah ditebak, jadi siapa
 * pun bisa menambahkannya ke grupnya sendiri — yang tidak bisa mereka lakukan
 * adalah menyetujuinya.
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
            'grupAktif' => TelegramGrup::query()->where('aktif', true)->first(),
            // Yang menunggu ditampilkan terpisah, bukan dicampur dalam satu
            // daftar berlencana: yang perlu dikerjakan Super Admin hanya ada di
            // sini, dan mencampurnya membuat satu-satunya tindakan yang
            // menunggu tenggelam di antara baris yang sudah selesai.
            'menunggu' => TelegramGrup::query()->where('aktif', false)->latest()->get(),
            'bot' => $this->telegram->token() ? $this->telegram->infoBot() : [],
            'webhook' => $this->telegram->token() ? $this->telegram->infoWebhook() : [],
            'urlWebhook' => route('telegram.webhook'),
            'belum' => CallbackRequest::query()->where('status', 'pending')->count(),
        ]);
    }

    /**
     * Menyetujui satu grup sebagai penerima.
     *
     * Grup lain otomatis dinonaktifkan — lihat TelegramGrup::setujui(). Aturan
     * "hanya satu yang aktif" ditegakkan di modelnya, bukan di sini, supaya ia
     * tetap berlaku kalau suatu saat ada jalur kedua yang menyetujui grup.
     */
    public function setujui(TelegramGrup $grup)
    {
        $grup->setujui();

        return back()->with('success',
            $grup->label().' disetujui. Notifikasi berikutnya akan masuk ke sana.');
    }

    /**
     * Mencabut persetujuan, atau membuang grup yang menunggu.
     *
     * Barisnya dihapus, bukan sekadar dinonaktifkan. Grup yang dibuang akan
     * tercatat lagi sebagai menunggu begitu botnya ditambahkan ulang, jadi
     * tidak ada yang hilang permanen — sementara daftar yang menyimpan setiap
     * grup yang pernah menolak botnya hanya akan panjang tanpa guna.
     */
    public function hapus(TelegramGrup $grup)
    {
        $label = $grup->label();
        $grup->delete();

        return back()->with('success', $label.' dibuang dari daftar.');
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
     * Mengirim satu pesan uji ke grup yang aktif.
     *
     * Ada supaya pemasangannya bisa dibuktikan tanpa menunggu ada pengunjung
     * yang benar-benar mengisi formulir.
     */
    public function tes()
    {
        $grup = TelegramGrup::aktif();

        if ($grup === null) {
            return back()->with('error',
                'Belum ada grup yang disetujui. Tambahkan botnya ke grup, lalu setujui di sini.');
        }

        $terkirim = $this->telegram->kirim($grup->chat_id,
            "🧪 <b>Pesan uji</b>\n\n"
            ."Kalau pesan ini sampai, notifikasi callback sudah bisa dikirim ke grup ini.\n\n"
            .'Coba juga perintah /belum untuk melihat antreannya.');

        TelegramGrup::catatHasil($grup->chat_id, $terkirim === null ? 'Pesan uji gagal' : null);

        return $terkirim !== null
            ? back()->with('success', 'Pesan uji terkirim ke '.$grup->label().'.')
            : back()->with('error',
                'Pesan uji gagal terkirim. Pastikan botnya masih ada di grup itu dan '
                .'boleh mengirim pesan. Alasan persisnya ada di log aplikasi.');
    }
}

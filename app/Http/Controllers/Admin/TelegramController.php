<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallbackRequest;
use App\Models\TelegramPenerima;
use App\Services\Telegram;
use App\Support\Telepon;
use Illuminate\Http\Request;

/**
 * Pengaturan notifikasi callback lewat Telegram.
 *
 * KHUSUS SUPER ADMIN. Di sinilah daftar putih nomor penerimanya diatur, dan
 * daftar itulah yang berdiri antara orang asing dan nama beserta nomor telepon
 * seluruh prospek.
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
            // Yang belum dikonfirmasi diletakkan paling atas: itulah yang masih
            // menunggu tindakan, dan yang paling mudah terlupa.
            'penerima' => TelegramPenerima::query()
                ->orderByRaw('chat_id IS NULL DESC')
                ->orderByDesc('aktif')
                ->latest()
                ->get(),
            'bot' => $this->telegram->token() ? $this->telegram->infoBot() : [],
            'webhook' => $this->telegram->token() ? $this->telegram->infoWebhook() : [],
            'urlWebhook' => route('telegram.webhook'),
            'belum' => CallbackRequest::query()->where('status', 'pending')->count(),
        ]);
    }

    /**
     * Mendaftarkan satu nomor HP sebagai penerima yang sah.
     *
     * Nomornya belum bisa dikirimi apa pun pada titik ini — bot Telegram tidak
     * bisa mengirim ke nomor telepon. Yang terjadi di sini hanya pencatatan
     * haknya; chat id-nya menyusul begitu orangnya menekan "Bagikan nomor" di
     * bot, dan Telegram yang membuktikan bahwa nomor itu memang miliknya.
     */
    public function tambah(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nomor' => ['required', 'string', 'max:30'],
        ], [], ['nama' => 'nama', 'nomor' => 'nomor HP']);

        $baku = Telepon::internasional($data['nomor']);

        if ($baku === null) {
            return back()->withInput()->withErrors([
                'nomor' => 'Nomor HP itu sepertinya kurang lengkap. Contoh: 0812 3456 7890.',
            ]);
        }

        // Diperiksa pada bentuk BAKUNYA, bukan pada teks yang diketik.
        // "0813-3333-1686" dan "+62 813 3333 1686" adalah nomor yang sama, dan
        // pemeriksaan yang bisa dilewati hanya dengan menambah tanda hubung
        // akan menghasilkan dua baris untuk satu orang — lalu ia menerima tiap
        // notifikasi dua kali.
        if (TelegramPenerima::query()->where('nomor', $baku)->exists()) {
            return back()->withInput()->withErrors([
                'nomor' => 'Nomor ini sudah ada di daftar penerima.',
            ]);
        }

        TelegramPenerima::create([
            'nama' => $data['nama'],
            'nomor' => $baku,
            'aktif' => true,
        ]);

        return back()->with('success',
            $data['nama'].' didaftarkan. Sekarang minta dia membuka bot lalu menekan '
            .'tombol "Bagikan nomor saya".');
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
                'Belum ada penerima yang siap dikirimi. Daftarkan nomornya dulu, '
                .'lalu minta orangnya menekan "Bagikan nomor saya" di bot.');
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
     * Menghapus nomor dari daftar putih.
     *
     * Berbeda dari menonaktifkan hanya pada jejaknya: yang dinonaktifkan tetap
     * tercatat beserta nomornya dan tinggal dinyalakan lagi, sedangkan yang
     * dihapus harus didaftarkan dari awal. Keduanya sama-sama langsung mencabut
     * hak menerima notifikasi.
     */
    public function hapus(TelegramPenerima $penerima)
    {
        $label = $penerima->label();
        $penerima->delete();

        return back()->with('success', $label.' dihapus dari daftar penerima.');
    }
}

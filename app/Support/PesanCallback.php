<?php

namespace App\Support;

use App\Models\CallbackRequest;

/**
 * Menyusun teks dan tombol notifikasi callback untuk Telegram.
 *
 * Dipisahkan dari pengirimnya supaya bentuk pesannya bisa diuji tanpa
 * menyentuh jaringan sama sekali — dan supaya satu pesan yang sama bisa
 * disusun ulang saat tombolnya ditekan, tanpa menyalin susunannya dua kali.
 */
class PesanCallback
{
    /**
     * Awalan callback_data. Dipakai juga oleh webhook saat membacanya kembali.
     *
     * Telegram membatasi callback_data pada 64 bita, jadi bentuknya dibuat
     * sependek mungkin: "cb:done:123". Yang panjang akan ditolak diam-diam
     * oleh Telegram — tombolnya terkirim, tetapi tidak pernah bisa ditekan.
     */
    public const AKSI = ['done', 'nowa', 'undo'];

    /** Isi callback_data untuk satu aksi pada satu permintaan. */
    public static function data(string $aksi, int|string $id): string
    {
        return 'cb:'.$aksi.':'.$id;
    }

    /**
     * Membaca kembali callback_data.
     *
     * Memulangkan null untuk apa pun yang bentuknya tidak persis sesuai —
     * termasuk aksi yang tidak dikenal. Data ini datang dari luar dan bisa
     * dikarang; yang tidak cocok dibuang, bukan ditebak maksudnya.
     *
     * @return array{aksi: string, id: int}|null
     */
    public static function bacaData(?string $data): ?array
    {
        if (! is_string($data) || ! preg_match('/^cb:([a-z]+):(\d+)$/', $data, $cocok)) {
            return null;
        }

        if (! in_array($cocok[1], self::AKSI, true)) {
            return null;
        }

        return ['aksi' => $cocok[1], 'id' => (int) $cocok[2]];
    }

    /**
     * Teks notifikasi untuk satu permintaan callback.
     *
     * SELURUH NILAI DARI PENGUNJUNG DILEWATKAN htmlspecialchars. Pesannya
     * dikirim dengan parse_mode HTML, jadi nama yang memuat tanda < akan
     * membuat Telegram menolak seluruh pesannya — dan notifikasi yang hilang
     * karena satu aksara adalah kegagalan yang paling sulit ditebak sebabnya.
     */
    public static function teks(CallbackRequest $callback): string
    {
        $zona = config('waktu.zona', 'Asia/Jakarta');
        $lokal = config('waktu.lokal', 'id');

        $baris = [self::judul($callback->status), ''];

        $baris[] = '👤 <b>'.self::aman($callback->nama).'</b>';

        // Kolom kontak bisa berisi email, bukan nomor: formulir di beranda dulu
        // menerima keduanya di satu isian. Jadi labelnya menyesuaikan isinya,
        // bukan selalu menulis "Nomor".
        if ($callback->kontak) {
            $ikon = Telepon::internasional($callback->kontak) !== null ? '📱' : '📝';
            $baris[] = $ikon.' <code>'.self::aman($callback->kontak).'</code>';
        }

        if ($callback->email) {
            $baris[] = '✉️ '.self::aman($callback->email);
        }

        if ($callback->waktu_hubungi) {
            $baris[] = '🕐 '.self::aman($callback->waktu_hubungi);
        }

        if ($callback->tanggal_hubungi) {
            $baris[] = '📅 Diminta: '.$callback->tanggal_hubungi
                ->locale($lokal)->translatedFormat('d M Y');
        }

        if ($callback->created_at) {
            $baris[] = '🗓 Masuk: '.$callback->created_at->copy()
                ->timezone($zona)->locale($lokal)->translatedFormat('d M Y, H.i').' WIB';
        }

        // Asal kunjungan ditaruh PALING BAWAH, sesudah data yang dipakai
        // menghubungi orangnya. Yang membaca kartu ini sedang bersiap menelepon;
        // iklan mana yang membawanya berguna untuk laporan, bukan untuk
        // percakapannya. Barisnya hilang sama sekali kalau tidak tercatat,
        // bukan ditulis "tidak diketahui" — satu baris kosong yang berulang di
        // setiap kartu hanya mengajari orang berhenti membaca bagian bawah.
        if ($callback->asal_kunjungan) {
            $baris[] = '📣 Dari: '.self::aman($callback->asal_kunjungan);
        }

        return implode("\n", $baris);
    }

    /** Baris pertama pesan, menyesuaikan status terakhirnya. */
    private static function judul(?string $status): string
    {
        return match ($status) {
            'contacted' => '✅ <b>Sudah dihubungi</b>',
            'wa_not_found' => '⚠️ <b>WA tidak ditemukan</b>',
            default => '🔔 <b>Permintaan Callback Baru</b>',
        };
    }

    /**
     * Tombol untuk satu permintaan, menyesuaikan statusnya.
     *
     * Yang sudah ditandai tidak lagi menampilkan tombol penandaan, hanya
     * "Batalkan". Menyisakan tombol "Sudah dihubungi" pada baris yang sudah
     * ditandai membuat dua orang menekannya bergantian tanpa tahu rekannya
     * sudah menanganinya.
     *
     * @return array<int, array<int, array<string, string>>>
     */
    public static function tombol(CallbackRequest $callback): array
    {
        $tombol = [];

        if ($wa = $callback->tautanWa()) {
            $tombol[] = [['text' => '💬 Chat WhatsApp', 'url' => $wa]];
        }

        if ($callback->status === 'pending') {
            $tombol[] = [
                ['text' => '✅ Sudah dihubungi', 'callback_data' => self::data('done', $callback->id)],
                ['text' => '⚠️ WA tidak ada', 'callback_data' => self::data('nowa', $callback->id)],
            ];
        } else {
            $tombol[] = [
                ['text' => '↩️ Batalkan, kembali ke Belum', 'callback_data' => self::data('undo', $callback->id)],
            ];
        }

        if ($panel = self::tautanPanel()) {
            $tombol[] = [['text' => '🔗 Buka panel', 'url' => $panel]];
        }

        return $tombol;
    }

    /**
     * Tautan ke tab "Belum ditindaklanjuti" di panel.
     *
     * Memulangkan null kalau APP_URL belum berupa alamat http. Telegram
     * menolak seluruh pesan yang memuat tombol url tidak sah, jadi tautan yang
     * meragukan lebih baik tidak ikut daripada menjatuhkan notifikasinya.
     */
    public static function tautanPanel(): ?string
    {
        $dasar = rtrim((string) config('app.url'), '/');

        if (! preg_match('#^https?://#', $dasar)) {
            return null;
        }

        return $dasar.'/admin/callback?status=pending';
    }

    /**
     * Pesan ringkasan untuk perintah /belum.
     *
     * @param  int  $total  Seluruh yang belum ditindaklanjuti, bukan yang ditampilkan.
     */
    public static function ringkasanBelum(int $total, int $ditampilkan): string
    {
        if ($total === 0) {
            return "✅ <b>Tidak ada yang menunggu</b>\n\n"
                .'Semua permintaan callback sudah ditindaklanjuti.';
        }

        $teks = "📋 <b>Belum ditindaklanjuti: {$total}</b>";

        if ($ditampilkan < $total) {
            $sisa = $total - $ditampilkan;
            $teks .= "\n\nYang terlama ditampilkan {$ditampilkan} di bawah ini. "
                ."Sisanya {$sisa} lagi — buka panel untuk daftar lengkapnya.";
        } else {
            $teks .= "\n\nRinciannya menyusul di bawah ini.";
        }

        return $teks;
    }

    private static function aman(?string $nilai): string
    {
        return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

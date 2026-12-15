<?php

namespace App\Http\Controllers;

use App\Models\CallbackRequest;
use App\Support\Telepon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/**
 * Halaman Minta Dihubungi.
 *
 * Form di beranda tetap ada dan tidak diubah perilakunya. Halaman ini
 * menanyakan lebih lengkap — nomor telepon dan email terpisah — dan punya
 * alamatnya sendiri, supaya bisa ditautkan dari iklan, pesan WhatsApp, atau
 * di mana pun tanpa harus menyuruh orang menggulir beranda sampai ke bawah.
 */
class MintaDihubungiController extends Controller
{
    /** Permintaan per alamat IP dalam satu jam, kalau .env tidak menyebut lain. */
    private const MAKS_PERCOBAAN = 5;

    private const JENDELA_DETIK = 3600;

    /**
     * Batas permintaan per IP, dibaca dari config.
     *
     * Dibuat bisa diatur dari .env supaya bisa dimatikan sementara saat
     * menguji pelacakan iklan — menguji konversi menuntut pengiriman form
     * berkali-kali, dan batas lima per jam menghabiskannya dalam beberapa
     * menit. Mematikannya lewat .env jauh lebih aman daripada membuang
     * kodenya, sebab kode yang dibuang gampang lupa dikembalikan.
     *
     * Isi 0 untuk mematikan. Kosongkan atau hapus barisnya untuk kembali
     * ke lima per jam.
     */
    private function batasPermintaan(): int
    {
        return (int) config('kontak.batas_minta_dihubungi', self::MAKS_PERCOBAAN);
    }

    public function index()
    {
        return view('pages.minta-dihubungi', [
            'rentangWaktu' => config('kontak.rentang_waktu', []),
        ]);
    }

    public function store(Request $request)
    {
        // Dibatasi per IP. Form ini terbuka tanpa login dan isinya masuk ke
        // daftar kerja admin, jadi tanpa pembatasan satu orang bisa memenuhi
        // daftar itu dengan ratusan baris dalam hitungan menit.
        $kunci = 'minta-dihubungi:' . $request->ip();
        $batas = $this->batasPermintaan();

        if ($batas > 0 && RateLimiter::tooManyAttempts($kunci, $batas)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);

            return back()->withInput()->with('error',
                "Terlalu banyak permintaan dari perangkat ini. Coba lagi dalam {$menit} menit, "
                . 'atau hubungi kami langsung lewat WhatsApp.');
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],

            // Diterima apa adanya lalu dirapikan sendiri. Orang menulis
            // nomornya dengan beragam cara — "0813-3333-1686",
            // "+62 813 3333 1686" — dan menolak semuanya kecuali satu bentuk
            // hanya membuat orang menyerah di formulir, bukan membuat datanya
            // lebih benar.
            'telepon' => ['required', 'string', 'max:25', 'regex:/^[0-9+().\-\s]{8,25}$/'],

            'email' => ['required', 'email', 'max:100'],

            // Daftarnya tertutup dan dibaca dari config yang sama dengan
            // dropdown-nya, supaya pilihan yang ditawarkan tidak pernah
            // berbeda dari yang diterima server.
            'waktu_hubungi' => ['required', Rule::in(config('kontak.rentang_waktu', []))],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'telepon.required' => 'Nomor HP wajib diisi.',
            'telepon.regex' => 'Nomor HP hanya boleh berisi angka dan tanda baca nomor telepon.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Tulis alamat email yang benar, contohnya nama@gmail.com.',
            'waktu_hubungi.required' => 'Pilih rentang waktu Anda bisa dihubungi.',
            'waktu_hubungi.in' => 'Pilih rentang waktu dari daftar yang tersedia.',
        ], [
            'nama' => 'nama lengkap',
            'telepon' => 'nomor HP',
            'email' => 'email',
            'waktu_hubungi' => 'rentang waktu',
        ]);

        // Diperiksa setelah bentuknya sah: "0000" lolos regex tetapi bukan
        // nomor mana pun, dan baris yang nomornya tidak bisa dihubungi hanya
        // membuang waktu admin.
        if (Telepon::internasional($validated['telepon']) === null) {
            return back()->withInput()->withErrors([
                'telepon' => 'Nomor HP itu sepertinya kurang lengkap. Contoh: 0812 3456 7890.',
            ]);
        }

        /*
         | Menolak permintaan ganda.
         |
         | Diperiksa pada bentuk BAKU nomor dan email, bukan pada teks yang
         | diketik. "0813-3333-1686" dan "+62 813 3333 1686" adalah nomor yang
         | sama; pemeriksaan yang membandingkan teks apa adanya bisa dilewati
         | hanya dengan menambah satu tanda hubung, dan itu bukan pemeriksaan.
         |
         | Pesannya menyebut terus terang bahwa nomornya sudah terdaftar. Itu
         | memang memberi tahu penanya bahwa nomor tertentu pernah mengirim
         | permintaan — tetapi menyamarkannya jauh lebih merugikan: orang yang
         | benar-benar ingin dihubungi akan mengira permintaannya masuk,
         | padahal tidak ada yang tersimpan. Penyalahgunaannya pun tertahan
         | pembatas laju di atas, yang hanya mengizinkan lima percobaan per jam
         | per alamat IP.
         */
        if (CallbackRequest::nomorSudahDipakai($validated['telepon'])) {
            return back()->withInput()->withErrors([
                'telepon' => 'Nomor HP ini sudah pernah mengirim permintaan. '
                    . 'Tim kami akan menghubungi Anda. Kalau mendesak, silakan chat WhatsApp kami.',
            ]);
        }

        if (CallbackRequest::emailSudahDipakai($validated['email'])) {
            return back()->withInput()->withErrors([
                'email' => 'Email ini sudah pernah mengirim permintaan. '
                    . 'Tim kami akan menghubungi Anda. Kalau mendesak, silakan chat WhatsApp kami.',
            ]);
        }

        // Hitungannya hanya dicatat kalau pembatasnya menyala. Saat dimatikan,
        // tidak ada jejak yang menumpuk dan langsung berlaku lagi begitu
        // dinyalakan kembali.
        //
        // Dicatat SETELAH pemeriksaan ganda. Kalau dicatat lebih dulu, orang
        // yang nomornya terlanjur terdaftar menghabiskan jatahnya hanya untuk
        // menerima penolakan — padahal ia belum sempat mengirim apa pun.
        if ($batas > 0) {
            RateLimiter::hit($kunci, self::JENDELA_DETIK);
        }

        CallbackRequest::create([
            'nama' => $validated['nama'],
            // Nomornya masuk ke kolom yang sama dengan form beranda, supaya
            // panel admin membaca satu kolom saja untuk kontak utama.
            'kontak' => $validated['telepon'],
            'email' => $validated['email'],
            'waktu_hubungi' => $validated['waktu_hubungi'],
            // Tanggal tidak ditanyakan di halaman ini. Dibiarkan kosong, bukan
            // diisi hari ini: mengisinya sendiri berarti mengarang janji yang
            // tidak pernah dibuat pengunjung.
            'tanggal_hubungi' => null,
        ]);

        return redirect()->route('minta-dihubungi')->with('success',
            'Permintaan Anda sudah kami terima. Tim kami akan menghubungi pada rentang waktu '
            . 'yang Anda pilih. Kalau ingin lebih cepat, silakan chat WhatsApp kami sekarang.');
    }
}

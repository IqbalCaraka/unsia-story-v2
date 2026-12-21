<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Verifikasi dua langkah untuk Super Admin.
 *
 * Dua urusan berbeda ada di satu kelas karena keduanya berbagi aturan yang
 * sama tentang apa yang sah dan tidak:
 *
 *   1. TANTANGAN  — diminta saat masuk, sesudah password benar
 *   2. PENGATURAN — memasang, mengonfirmasi, dan mematikannya
 */
class OtpController extends Controller
{
    /** Nama penerbit yang tampil di aplikasi autentikator. */
    private const PENERBIT = 'UNSIA Story Panel';

    /** Kunci session yang menandai login tertunda. */
    private const SESSION_USER = 'otp.user_id';

    private const SESSION_INGAT = 'otp.ingat';

    /**
     * Batas percobaan kode.
     *
     * Kodenya cuma enam digit — sejuta kemungkinan. Tanpa pembatas, satu skrip
     * bisa mencobanya semua dalam hitungan menit, dan seluruh lapisan ini tidak
     * ada gunanya. Lima percobaan per sepuluh menit membuat peluangnya praktis
     * nol tanpa menyusahkan orang yang sekadar salah ketik.
     */
    private const MAKS_PERCOBAAN = 5;

    private const JENDELA_DETIK = 600;

    // ================= TANTANGAN SAAT MASUK =================

    public function tampilkanTantangan(Request $request)
    {
        if (! $this->penggunaTertunda($request)) {
            return redirect()->route('login');
        }

        return view('auth.otp-tantangan');
    }

    public function verifikasiTantangan(Request $request)
    {
        $pengguna = $this->penggunaTertunda($request);

        if (! $pengguna) {
            return redirect()->route('login');
        }

        $request->validate(['kode' => 'required|string|max:20'], [], ['kode' => 'kode']);

        $kunci = 'otp:'.$pengguna->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            return back()->withErrors([
                'kode' => 'Terlalu banyak percobaan. Coba lagi dalam '
                    .ceil(RateLimiter::availableIn($kunci) / 60).' menit.',
            ]);
        }

        $kode = trim($request->input('kode'));

        // Kode pemulihan dicoba juga, bukan hanya kode dari aplikasi. Bentuknya
        // berbeda jelas — mengandung tanda hubung dan huruf — jadi keduanya
        // tidak mungkin tertukar.
        $lolos = Totp::cocok((string) $pengguna->otp_rahasia, $kode)
            || $pengguna->pakaiKodePemulihan($kode);

        if (! $lolos) {
            RateLimiter::hit($kunci, self::JENDELA_DETIK);

            return back()->withErrors(['kode' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        RateLimiter::clear($kunci);

        $ingat = (bool) $request->session()->pull(self::SESSION_INGAT, false);
        $request->session()->forget(self::SESSION_USER);

        Auth::login($pengguna, $ingat);

        // Diputar ulang SESUDAH login, bukan sebelum: id session yang dipakai
        // saat menunggu kode tidak boleh berlanjut menjadi id session yang
        // sudah berwenang penuh.
        $request->session()->regenerate();

        $pengguna->forceFill(['terakhir_login_pada' => now()])->saveQuietly();

        $pesan = $pengguna->sisaKodePemulihan() === 0
            ? 'Kode pemulihan Anda habis. Buat yang baru di halaman Keamanan.'
            : null;

        return redirect()->intended('/admin')->with('warning', $pesan);
    }

    public function batalkanTantangan(Request $request)
    {
        $request->session()->forget([self::SESSION_USER, self::SESSION_INGAT]);

        return redirect()->route('login');
    }

    // ================= PENGATURAN =================

    public function tampilkanPengaturan(Request $request)
    {
        $pengguna = $request->user();

        // Rahasia yang sudah dibuat tetapi belum dikonfirmasi tetap dipakai
        // ulang, bukan dibuat baru tiap kali halaman dibuka: kalau diganti,
        // QR yang sudah terlanjur dipindai jadi tidak cocok lagi.
        $belumSelesai = $pengguna->otp_rahasia !== null && $pengguna->otp_dikonfirmasi_pada === null;

        return view('auth.otp-pengaturan', [
            'aktif' => $pengguna->otpAktif(),
            'rahasia' => $belumSelesai ? $pengguna->otp_rahasia : null,
            'uri' => $belumSelesai
                ? Totp::uri($pengguna->otp_rahasia, $this->namaAkun($pengguna), self::PENERBIT)
                : null,
            'sisaPemulihan' => $pengguna->sisaKodePemulihan(),
        ]);
    }

    /** Membuat rahasia baru dan menampilkan QR-nya. Belum berlaku. */
    public function pasang(Request $request)
    {
        $pengguna = $request->user();

        if ($pengguna->otpAktif()) {
            return back()->with('error', 'Verifikasi dua langkah sudah aktif. Matikan dulu kalau ingin memasang ulang.');
        }

        $pengguna->forceFill([
            'otp_rahasia' => Totp::rahasiaBaru(),
            'otp_dikonfirmasi_pada' => null,
        ])->save();

        return redirect()->route('otp.pengaturan');
    }

    /**
     * Mengonfirmasi pemasangan dengan satu kode sungguhan.
     *
     * Inilah yang membuatnya berlaku. Tanpa langkah ini, orang yang salah
     * memindai QR atau jam ponselnya meleset akan terkunci di luar akunnya
     * sendiri pada percobaan masuk berikutnya — dan tidak ada Terminal di
     * server untuk membatalkannya.
     */
    public function konfirmasi(Request $request)
    {
        $pengguna = $request->user();

        $request->validate(['kode' => 'required|string|max:20'], [], ['kode' => 'kode']);

        if ($pengguna->otp_rahasia === null) {
            return redirect()->route('otp.pengaturan')->with('error', 'Belum ada rahasia yang dipasang.');
        }

        if (! Totp::cocok($pengguna->otp_rahasia, $request->input('kode'))) {
            return back()->withErrors([
                'kode' => 'Kode salah. Periksa apakah jam ponsel Anda tepat, lalu coba kode terbaru.',
            ]);
        }

        $pengguna->forceFill(['otp_dikonfirmasi_pada' => now()])->save();

        // Kode pemulihan hanya ditampilkan SEKALI, lewat session sekali pakai.
        // Menyimpannya untuk bisa dibuka lagi berarti menyimpan kodenya dalam
        // bentuk terbaca — dan itu persis yang ingin dihindari.
        return redirect()->route('otp.pengaturan')
            ->with('kodePemulihan', $pengguna->buatKodePemulihan());
    }

    public function buatUlangPemulihan(Request $request)
    {
        $pengguna = $request->user();

        if (! $pengguna->otpAktif()) {
            return back()->with('error', 'Verifikasi dua langkah belum aktif.');
        }

        return redirect()->route('otp.pengaturan')
            ->with('kodePemulihan', $pengguna->buatKodePemulihan());
    }

    /**
     * Mematikan, dengan password sebagai penghalang.
     *
     * Password diminta lagi karena sesi yang sedang terbuka bisa saja bukan
     * milik pemiliknya — laptop yang ditinggal tidak terkunci sudah cukup.
     * Tanpa penghalang ini, lapisan kedua bisa dilucuti tanpa mengetahui
     * apa pun selain cara menekan tombol.
     */
    public function matikan(Request $request)
    {
        $request->validate(['password' => 'required|string']);

        if (! Auth::validate(['email' => $request->user()->email, 'password' => $request->input('password')])) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $request->user()->matikanOtp();

        return redirect()->route('otp.pengaturan')
            ->with('success', 'Verifikasi dua langkah dimatikan.');
    }

    // ================= PEMBANTU =================

    /**
     * Pengguna yang sedang menunggu kode, atau null.
     *
     * Dibaca dari session, bukan dari Auth: pada tahap ini password memang
     * sudah benar, tetapi orangnya BELUM masuk. Menjadikannya sudah masuk lalu
     * membatasi halamannya satu per satu adalah cara yang pasti bocor di
     * halaman yang terlewat.
     */
    private function penggunaTertunda(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_USER);

        if (! $id) {
            return null;
        }

        $pengguna = User::find($id);

        // Keadaannya bisa berubah di tengah jalan — rolenya diturunkan, atau
        // OTP-nya dimatikan dari akun lain. Kalau tidak lagi perlu OTP,
        // tantangan ini tidak boleh dilanjutkan dengan diam.
        return $pengguna?->perluOtp() ? $pengguna : null;
    }

    private function namaAkun(User $pengguna): string
    {
        return $pengguna->email ?: ($pengguna->nim ?: ('pengguna-'.$pengguna->id));
    }

    /** Dipakai LoginController untuk menitipkan login yang tertunda. */
    public static function tundaLogin(Request $request, User $pengguna, bool $ingat): void
    {
        $request->session()->put(self::SESSION_USER, $pengguna->id);
        $request->session()->put(self::SESSION_INGAT, $ingat);
    }
}

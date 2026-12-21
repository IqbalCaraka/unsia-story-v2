@extends('layouts.admin')

@section('title', 'Keamanan Akun')
@section('page-title', 'Keamanan Akun')

@section('content')
@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $kunci => $warna)
    @if (session($kunci))
        <div class="alert alert-{{ $warna }} alert-dismissible fade show">
            {{ session($kunci) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach

{{-- Kode pemulihan hanya tampil SEKALI, lewat session sekali pakai. Menyimpannya
     supaya bisa dibuka lagi berarti menyimpan kodenya dalam bentuk terbaca —
     dan itu persis yang ingin dihindari. --}}
@if (session('kodePemulihan'))
    <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #f0c040 !important;">
        <div class="card-body">
            <h5 class="fw-bold mb-1">
                <i class="fas fa-key text-warning me-1"></i> Simpan kode pemulihan ini sekarang
            </h5>
            <p class="text-muted small mb-3">
                Inilah satu-satunya kesempatan membacanya. Kode ini jalan masuk Anda kalau
                ponselnya hilang atau aplikasinya terhapus. Tiap kode hanya bisa dipakai sekali.
            </p>

            <div class="row g-2 mb-3">
                @foreach (session('kodePemulihan') as $kode)
                    <div class="col-6 col-md-3">
                        <code class="d-block text-center py-2 bg-light border rounded"
                              style="font-size: 15px; letter-spacing: 1px;">{{ $kode }}</code>
                    </div>
                @endforeach
            </div>

            <div class="alert alert-warning py-2 px-3 small mb-0">
                <strong>Jangan simpan di ponsel yang sama</strong> dengan aplikasi autentikatornya.
                Kalau ponsel itu hilang, keduanya ikut hilang sekaligus. Cetak, atau simpan di
                pengelola kata sandi.
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Verifikasi Dua Langkah</h5>
                <p class="text-muted small mb-3">
                    Lapisan kedua sesudah password. Kalau password Anda bocor, orang itu tetap
                    tidak bisa masuk tanpa ponsel Anda.
                </p>

                @if ($aktif)
                    <div class="alert alert-success d-flex align-items-center gap-2">
                        <i class="fas fa-shield-halved"></i>
                        <div>
                            <strong>Aktif.</strong>
                            Sisa kode pemulihan: <strong>{{ $sisaPemulihan }}</strong>.
                            @if ($sisaPemulihan <= 2)
                                <div class="small mt-1">Tinggal sedikit — sebaiknya buat yang baru.</div>
                            @endif
                        </div>
                    </div>

                    <form action="{{ route('otp.pemulihan') }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Buat kode pemulihan baru? Kode lama langsung tidak berlaku.')">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-rotate me-1"></i> Buat ulang kode pemulihan
                        </button>
                    </form>

                @elseif ($rahasia)
                    {{-- Rahasia sudah dibuat tetapi belum dikonfirmasi. Belum berlaku,
                         jadi tidak ada risiko terkunci di luar kalau QR-nya salah
                         pindai — orangnya tinggal menutup halaman ini. --}}
                    <p class="fw-semibold mb-2">Langkah 1 &mdash; pindai dengan aplikasi autentikator</p>
                    <p class="text-muted small">
                        Google Authenticator, Authy, atau Microsoft Authenticator &mdash; semuanya bisa.
                    </p>

                    <div class="text-center my-3">
                        <div id="qr" style="display:inline-block; padding:12px; background:#fff; border:1px solid #dee2e6; border-radius:10px;"></div>
                    </div>

                    <p class="text-muted small mb-1">Tidak bisa memindai? Ketik kode ini manual:</p>
                    <code class="d-block text-center py-2 mb-4 bg-light border rounded"
                          style="font-size: 15px; letter-spacing: 2px;">{{ \App\Support\Totp::rapi($rahasia) }}</code>

                    <p class="fw-semibold mb-2">Langkah 2 &mdash; buktikan sudah bekerja</p>
                    <p class="text-muted small">
                        Ketik kode enam digit yang sekarang tampil di aplikasi. Verifikasi dua
                        langkah baru berlaku sesudah ini &mdash; jadi kalau pemindaiannya gagal,
                        Anda tidak akan terkunci di luar.
                    </p>

                    <form action="{{ route('otp.konfirmasi') }}" method="POST" class="row g-2 align-items-start">
                        @csrf
                        <div class="col-sm-5">
                            <input type="text" name="kode" inputmode="numeric" autocomplete="one-time-code"
                                   class="form-control text-center @error('kode') is-invalid @enderror"
                                   style="font-size: 20px; letter-spacing: 6px; font-weight: 700;"
                                   placeholder="000000" maxlength="20" required autofocus>
                            @error('kode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-auto">
                            <button type="submit" class="btn btn-gold">
                                <i class="fas fa-check me-1"></i> Aktifkan
                            </button>
                        </div>
                    </form>

                @else
                    <div class="alert alert-secondary">
                        <i class="fas fa-shield-halved me-1"></i>
                        Belum aktif. Akun Anda hanya dijaga password.
                    </div>

                    <form action="{{ route('otp.pasang') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-gold">
                            <i class="fas fa-mobile-screen me-1"></i> Pasang sekarang
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if ($aktif)
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold text-danger mb-2">Matikan verifikasi dua langkah</h6>
                    <p class="text-muted small">
                        Akun Anda akan kembali dijaga password saja. Password diminta lagi di
                        bawah karena sesi yang sedang terbuka belum tentu milik Anda &mdash;
                        laptop yang ditinggal tidak terkunci sudah cukup.
                    </p>

                    <form action="{{ route('otp.matikan') }}" method="POST"
                          onsubmit="return confirm('Matikan verifikasi dua langkah?')">
                        @csrf
                        @method('DELETE')
                        <input type="password" name="password" required
                               class="form-control mb-2 @error('password') is-invalid @enderror"
                               placeholder="Password Anda" autocomplete="current-password">
                        @error('password')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            Matikan
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body">
                <h6 class="fw-bold mb-2">Kalau Anda terkunci di luar</h6>
                {{-- Jalan pemulihan terakhirnya sengaja TIDAK ditulis di halaman ini.
                     Siapa pun yang berhasil membuka sesi Super Admin orang lain akan
                     membacanya di sini juga, dan halaman ini justru dibuat untuk
                     menahan orang seperti itu. Prosedurnya disimpan di luar
                     repositori, di berkas dokumen internal. --}}
                <p class="text-muted small mb-0">
                    Ketik salah satu <strong>kode pemulihan</strong> Anda di kolom kode pada halaman
                    masuk &mdash; tempatnya sama dengan kode enam digit. Tiap kode hanya berlaku
                    sekali. Kalau kode pemulihannya ikut hilang, hubungi Super Admin lain;
                    prosedur membukanya ada di catatan internal pengelola.
                </p>
            </div>
        </div>
    </div>
</div>

@if (! $aktif && $rahasia)
    {{-- QR digambar di peramban, bukan di server: membuatnya di server menuntut
         pustaka baru, dan pustaka baru tidak bisa sampai ke server ini karena
         folder vendor tidak ikut di repositori. Versinya dikunci persis. --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var wadah = document.getElementById('qr');

        if (! wadah) {
            return;
        }

        // Kalau pustakanya gagal termuat - jaringan kantor memblokir CDN,
        // misalnya - QR-nya tidak muncul. Rahasia dalam bentuk teks di atas
        // tetap bisa diketik manual, jadi pemasangannya tidak buntu.
        if (typeof QRCode === 'undefined') {
            wadah.innerHTML = '<span class="text-muted small">Gambar QR gagal dimuat. '
                + 'Ketik kodenya manual dari bawah ini.</span>';

            return;
        }

        new QRCode(wadah, {
            text: @json($uri),
            width: 180,
            height: 180,
            correctLevel: QRCode.CorrectLevel.M
        });
    });
    </script>
@endif
@endsection

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Verifikasi Dua Langkah - UNSIA Story</title>
<link rel="icon" href="{{ asset('assets/images/favicon.png') }}" sizes="64x64" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/all.min.css') }}">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Lexend',sans-serif; min-height:100vh; background:linear-gradient(135deg,#0d1b2a,#1a2d4a); display:flex; align-items:center; justify-content:center; }
.otp-box { background:#fff; border-radius:16px; padding:40px 35px; max-width:400px; width:90%; box-shadow:0 15px 50px rgba(0,0,0,0.3); }
.otp-box img { display:block; margin:0 auto 20px; max-height:60px; }
.otp-box h2 { text-align:center; font-size:22px; margin-bottom:5px; color:#0d1b2a; }
.otp-box p.sub { text-align:center; color:#888; font-size:13px; margin-bottom:25px; line-height:1.7; }
.otp-box label { display:block; font-size:13px; font-weight:600; color:#333; margin-bottom:6px; }

/* Kolom kodenya dibuat besar dan berjarak: enam digit yang diketik terburu-buru
   dari layar ponsel mudah salah baca, dan kesalahan satu digit berarti satu
   percobaan terbuang dari jatah lima. */
.otp-box input[name="kode"] {
    width:100%; padding:14px 16px; border:2px solid #e0e0e0; border-radius:10px;
    font-size:24px; font-family:'Lexend',sans-serif; outline:none; margin-bottom:15px;
    text-align:center; letter-spacing:8px; font-weight:700; color:#0d1b2a;
    transition:border-color 0.3s;
}
.otp-box input[name="kode"]:focus { border-color:#2c7aff; }
.otp-box input[name="kode"]::placeholder { letter-spacing:6px; font-weight:400; color:#ccc; }
.otp-box button[type="submit"] { width:100%; padding:13px; background:#2c7aff; color:#fff; border:none; border-radius:10px; font-size:15px; font-weight:700; font-family:'Lexend',sans-serif; cursor:pointer; transition:opacity 0.3s; }
.otp-box button[type="submit"]:hover { opacity:0.9; }
.alert { background:#fce4ec; color:#c62828; padding:10px 15px; border-radius:8px; font-size:13px; font-weight:600; margin-bottom:15px; }
.bantuan { margin-top:22px; padding-top:18px; border-top:1px solid #eee; font-size:12px; color:#999; line-height:1.8; }
.bantuan strong { color:#555; }
.batal { display:block; width:100%; text-align:center; margin-top:16px; background:none; border:none; color:#888; font-size:13px; font-family:'Lexend',sans-serif; cursor:pointer; text-decoration:underline; padding:0; }
.batal:hover { color:#c62828; }
</style>
</head>
<body>

<div class="otp-box">
    <img src="{{ asset('assets/images/logo-unsia-story.png') }}" alt="UNSIA Story">
    <h2>Verifikasi Dua Langkah</h2>
    <p class="sub">
        Password Anda benar. Buka aplikasi autentikator di ponsel, lalu ketik
        kode enam digit yang sedang tampil di sana.
    </p>

    @if ($errors->any())
        <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('otp.tantangan') }}">
        @csrf

        <label for="kode">Kode Verifikasi</label>
        {{-- inputmode numeric memunculkan papan tuts angka di ponsel, dan
             autocomplete one-time-code membuat iOS menawarkan kodenya langsung
             dari pemberitahuan. autofocus supaya bisa langsung diketik. --}}
        <input type="text" id="kode" name="kode"
               inputmode="numeric" autocomplete="one-time-code"
               placeholder="000000" maxlength="20" autofocus required>

        <button type="submit">Masuk</button>
    </form>

    <div class="bantuan">
        <strong>Kode selalu ditolak?</strong>
        Kode berganti tiap 30 detik — pastikan Anda mengetik yang sedang tampil.
        Kalau tetap gagal, biasanya jam ponsel Anda meleset; nyalakan pengaturan
        waktu otomatis di ponsel.
        <br><br>
        <strong>Ponselnya hilang?</strong>
        Ketik salah satu kode pemulihan Anda di kolom di atas. Tiap kode hanya
        bisa dipakai sekali.
    </div>

    <form method="POST" action="{{ route('otp.batal') }}">
        @csrf
        <button type="submit" class="batal">Batal, kembali ke halaman masuk</button>
    </form>
</div>

</body>
</html>

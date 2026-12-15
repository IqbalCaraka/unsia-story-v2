{{-- Password baru, ditampilkan SEKALI.

     Isinya tidak tersimpan di mana pun — hanya numpang lewat di flash
     session. Begitu halaman ini dimuat ulang, passwordnya hilang selamanya
     dan satu-satunya cara mendapatkannya lagi adalah membuat password baru.
     Karena itu peringatannya ditulis tegas, bukan sebagai catatan kecil.

     Dipakai di dua halaman — Pengguna dan Status Akun — karena tombol
     kirimnya ada di keduanya, dan jawabannya kembali ke halaman asalnya. --}}
@if (session('passwordBaru'))
    <div class="alert alert-warning border-warning shadow-sm mb-4">
        <div class="d-flex align-items-start">
            <i class="fas fa-key fa-lg me-3 mt-1"></i>
            <div class="flex-grow-1">
                <div class="fw-bold mb-1">
                    Password baru untuk {{ session('passwordBaruUntuk') }}
                </div>
                <p class="small mb-2">
                    Sudah dikirim ke emailnya. Yang di bawah ini hanya untuk jaga-jaga kalau
                    emailnya tidak sampai — <strong>salin sekarang</strong>, sebab begitu halaman
                    ini ditinggalkan atau dimuat ulang, password ini hilang dan tidak bisa
                    dilihat lagi.
                </p>
                <div class="input-group" style="max-width: 420px;">
                    <input type="text" id="passwordBaru" class="form-control font-monospace fw-bold"
                           value="{{ session('passwordBaru') }}" readonly
                           onclick="this.select()">
                    <button class="btn btn-outline-dark" type="button" id="salinPassword">
                        <i class="fas fa-copy me-1"></i>Salin
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

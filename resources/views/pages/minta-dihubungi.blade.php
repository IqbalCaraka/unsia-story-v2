@extends('layouts.app')

@section('title', 'Minta Dihubungi - UNSIA Story')
@section('description', 'Minta dihubungi tim UNSIA Story. Isi nama, nomor HP, email, dan pilih rentang waktu Anda bisa dihubungi — atau chat WhatsApp kami sekarang juga.')
@section('keywords', 'minta dihubungi unsia, konsultasi kuliah online, tanya pendaftaran unsia, universitas siber asia')

@section('styles')
<style>
.md-wrap { max-width: 1040px; margin: 0 auto; }

.md-kartu {
    background: #fff;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 4px 24px rgba(13, 27, 42, .08);
    height: 100%;
}

.md-kartu h2 { font-size: 24px; font-weight: 800; margin-bottom: 6px; color: #0d1b2a; }
.md-kartu .md-sub { color: #6c7a90; font-size: 14px; margin-bottom: 24px; }

.md-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #0d1b2a;
    margin-bottom: 6px;
}

.md-kolom {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    font-family: 'Lexend', sans-serif;
    outline: none;
    transition: border-color .2s ease;
    background: #fff;
}

.md-kolom:focus { border-color: #2c7aff; }
.md-kolom.md-salah { border-color: #e53935; }

.md-galat { color: #e53935; font-size: 13px; margin-top: 6px; }
.md-bantuan { color: #8a95a5; font-size: 12px; margin-top: 6px; }

.md-kirim {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 10px;
    background: #2c7aff;
    color: #fff;
    font-size: 16px;
    font-weight: 700;
    font-family: 'Lexend', sans-serif;
    cursor: pointer;
    transition: background-color .2s ease;
}

.md-kirim:hover { background: #1b63d8; }

/* Panel WhatsApp. Gelap supaya berbeda tegas dari kartu formulir di
   sebelahnya: keduanya adalah dua jalan yang setara, bukan satu jalan utama
   dengan satu pelengkap. */
.md-wa {
    background: linear-gradient(160deg, #0d1b2a 0%, #16243a 100%);
    border-radius: 16px;
    padding: 36px 32px;
    color: #fff;
    text-align: center;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.md-wa .md-wa-ikon { font-size: 52px; color: #25d366; margin-bottom: 16px; }
.md-wa h3 { color: #fff; font-size: 22px; font-weight: 800; margin-bottom: 10px; }
.md-wa p { color: #b8c4d4; font-size: 14px; margin-bottom: 24px; }

.md-wa-tombol {
    display: inline-block;
    background: #25d366;
    color: #fff;
    padding: 14px 32px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 16px;
    text-decoration: none;
    transition: background-color .2s ease;
}

.md-wa-tombol:hover { background: #1faa52; color: #fff; }
.md-wa .md-wa-nomor { color: #8a95a5; font-size: 13px; margin-top: 16px; margin-bottom: 0; }

.md-pesan {
    border-radius: 12px;
    padding: 16px 20px;
    font-size: 14px;
    margin-bottom: 24px;
}

.md-pesan-sukses { background: #e8f5e9; border: 1px solid #a5d6a7; color: #1b5e20; }
.md-pesan-galat { background: #ffebee; border: 1px solid #ef9a9a; color: #b71c1c; }

@media (max-width: 991px) {
    .md-kartu, .md-wa { padding: 24px; }
    /* Panel WhatsApp pindah ke bawah formulir di layar sempit, dengan jarak
       sendiri — tanpa ini keduanya menempel dan terbaca sebagai satu blok. */
    .md-wa { margin-top: 24px; }
}
</style>
@endsection

@section('hero')
    @include('partials.page-hero', ['title' => 'Minta Dihubungi', 'crumbs' => ['Minta Dihubungi' => null]])
@endsection

@section('content')

<section style="padding: 70px 0;">
    <div class="container">
        <div class="md-wrap">

            @if (session('success'))
                <div class="md-pesan md-pesan-sukses">
                    <i class="fa-solid fa-circle-check me-1"></i>
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="md-pesan md-pesan-galat">
                    <i class="fa-solid fa-circle-exclamation me-1"></i>
                    {{ session('error') }}
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="md-kartu">
                        <h2>Minta Dihubungi</h2>
                        <p class="md-sub">
                            Isi data di bawah, tim kami akan menghubungi Anda pada rentang waktu
                            yang Anda pilih.
                        </p>

                        <form action="{{ route('minta-dihubungi.store') }}" method="POST">
                            @csrf

                            <div style="margin-bottom: 18px;">
                                <label for="nama" class="md-label">Nama Lengkap</label>
                                <input type="text" id="nama" name="nama"
                                       class="md-kolom @error('nama') md-salah @enderror"
                                       value="{{ old('nama') }}"
                                       placeholder="Nama lengkap Anda" required maxlength="100">
                                @error('nama')
                                    <div class="md-galat">{{ $message }}</div>
                                @enderror
                            </div>

                            <div style="margin-bottom: 18px;">
                                <label for="telepon" class="md-label">Nomor HP</label>
                                {{-- type="tel", bukan "text": di ponsel ia memunculkan papan tuts
                                     angka, dan isian nomor yang menampilkan papan tuts huruf
                                     membuat orang mengetik lebih lama dari yang perlu. --}}
                                <input type="tel" id="telepon" name="telepon"
                                       class="md-kolom @error('telepon') md-salah @enderror"
                                       value="{{ old('telepon') }}"
                                       placeholder="0812 3456 7890" required maxlength="25">
                                @error('telepon')
                                    <div class="md-galat">{{ $message }}</div>
                                @else
                                    <div class="md-bantuan">
                                        Nomor yang aktif WhatsApp, supaya kami bisa menghubungi lebih cepat.
                                    </div>
                                @enderror
                            </div>

                            <div style="margin-bottom: 18px;">
                                <label for="email" class="md-label">Email</label>
                                <input type="email" id="email" name="email"
                                       class="md-kolom @error('email') md-salah @enderror"
                                       value="{{ old('email') }}"
                                       placeholder="nama@gmail.com" required maxlength="100">
                                @error('email')
                                    <div class="md-galat">{{ $message }}</div>
                                @enderror
                            </div>

                            <div style="margin-bottom: 24px;">
                                <label for="waktu_hubungi" class="md-label">Rentang Waktu</label>
                                <select id="waktu_hubungi" name="waktu_hubungi"
                                        class="md-kolom @error('waktu_hubungi') md-salah @enderror" required>
                                    <option value="">Pilih rentang waktu</option>
                                    {{-- Pilihannya dari config, sama dengan yang dipakai form di
                                         beranda dan aturan validasinya — supaya yang ditawarkan
                                         tidak pernah berbeda dari yang diterima server. --}}
                                    @foreach ($rentangWaktu as $rentang)
                                        <option value="{{ $rentang }}"
                                                {{ old('waktu_hubungi') === $rentang ? 'selected' : '' }}>
                                            {{ $rentang }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('waktu_hubungi')
                                    <div class="md-galat">{{ $message }}</div>
                                @else
                                    <div class="md-bantuan">Waktu Indonesia Barat (WIB).</div>
                                @enderror
                            </div>

                            <button type="submit" class="md-kirim">
                                <i class="fa-solid fa-paper-plane me-1"></i> Kirim Permintaan
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="md-wa">
                        <div class="md-wa-ikon"><i class="fa-brands fa-whatsapp"></i></div>
                        <h3>Tidak Mau Menunggu?</h3>
                        <p>
                            Hubungi kami langsung lewat WhatsApp. Tim kami siap menjawab pertanyaan
                            Anda seputar pendaftaran, biaya, dan program studi di UNSIA.
                        </p>
                        <div>
                            <a class="md-wa-tombol"
                               href="https://wa.me/{{ config('kontak.cs.wa') }}?text={{ rawurlencode('Halo Admin UNSIA Story, saya ingin bertanya tentang kuliah di UNSIA.') }}"
                               target="_blank" rel="noopener">
                                <i class="fa-brands fa-whatsapp me-1"></i> Chat WhatsApp Sekarang
                            </a>
                        </div>
                        <p class="md-wa-nomor">{{ config('kontak.cs.telepon') }} — Buka 24 jam / 7 hari</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

@endsection

@section('scripts')
    {{-- Konversi Meta Pixel.

         Hanya dipasang pada halaman yang menampilkan pesan sukses, BUKAN pada
         setiap kali halaman dimuat. Formulir ini mengirim lewat POST lalu
         dialihkan kembali ke sini membawa pesan sukses di session, jadi
         keberadaan pesan itulah penanda bahwa satu permintaan benar-benar
         masuk ke basis data.

         Memasangnya saat halaman dimuat akan menghitung setiap pengunjung
         yang sekadar membuka halaman sebagai konversi — persis kekeliruan
         yang dilaporkan Meta.

         Data flash hanya bertahan satu permintaan, sehingga menyegarkan
         halaman setelahnya tidak menghitung konversi kedua kali.

         Dijaga MintaDihubungiTest. --}}
    @if (session('success'))
        <script>
            // fbq dimuat dari partials/tracking.blade.php. Diperiksa dulu
            // supaya halaman tidak melempar galat kalau skrip Meta gagal
            // termuat — misalnya diblokir pemblokir iklan.
            if (typeof fbq === 'function') {
                // Event-nya membawa identitasnya sendiri. Kolom URL di Test
                // Events pernah melaporkan beranda padahal event ini berasal
                // dari halaman Minta Dihubungi; dengan content_name dan
                // source_url, asal event bisa dipastikan tanpa bergantung
                // pada kolom yang keliru itu.
                fbq('track', 'CompleteRegistration', {
                    content_name: 'Minta Dihubungi',
                    content_category: 'Lead',
                    source_url: window.location.href
                });
            }
        </script>
    @endif
@endsection

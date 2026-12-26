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

/* Langkah berikutnya, muncul HANYA setelah formulir benar-benar terkirim.
   Dibuat sebagai blok di halaman, bukan pop-up: pop-up ditutup secara refleks
   sebelum dibaca, bisa diblokir, dan hilang selamanya begitu ditutup. Blok ini
   tetap di tempatnya selama halaman dibuka, jadi orang yang semula melewatinya
   masih bisa kembali membacanya.

   Gelap dan keemasan mengikuti halaman kode referral, supaya terbaca sebagai
   kelanjutan dari program yang sama - bukan iklan asing yang tiba-tiba
   menyela setelah formulir terkirim. */
/* Modal dua pilihan sesudah formulir terkirim. Gelap dan keemasan mengikuti
   halaman kode referral, supaya terbaca sebagai kelanjutan program yang sama. */
.md-modal .modal-content {
    background: linear-gradient(160deg, #0d1b2a 0%, #16243a 100%);
    border: none;
    border-radius: 16px;
    color: #fff;
}

.md-modal .modal-header { border-bottom: 1px solid rgba(255, 255, 255, .1); padding: 20px 24px; }
.md-modal .modal-title { color: #fff; font-size: 18px; font-weight: 800; }
/* Tombol tutup bawaan Bootstrap berwarna gelap; di atas latar ini ia tak terlihat. */
.md-modal .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
.md-modal .modal-body { padding: 24px; }
.md-modal p { color: #b8c4d4; font-size: 14px; line-height: 1.8; margin: 0 0 14px; }
.md-modal p a { color: #6ea8ff; font-weight: 600; }

/* Kedua pilihan dibuat setara tingginya, dengan tombol rata di dasarnya -
   supaya tidak ada yang terbaca sebagai pilihan utama dan satunya pelengkap. */
.md-pilih {
    background: rgba(255, 255, 255, .05);
    border: 1px solid rgba(255, 255, 255, .1);
    border-radius: 12px;
    padding: 18px 20px;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.md-pilih h6 { color: #fff; font-size: 15px; font-weight: 800; margin-bottom: 10px; }
.md-pilih .md-pilih-aksi { margin-top: auto; padding-top: 4px; }

.md-lanjut-kode { list-style: none; padding: 0; margin: 0 0 14px; }
.md-lanjut-kode li { color: #b8c4d4; font-size: 14px; line-height: 1.9; }
.md-lanjut-kode b { color: #f0c040; font-weight: 800; letter-spacing: .5px; word-break: break-all; }

.md-lanjut-tombol {
    display: block;
    text-align: center;
    background: #f0c040;
    color: #0d1b2a;
    padding: 13px 24px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 15px;
    text-decoration: none;
    transition: background-color .2s ease;
}

.md-lanjut-tombol:hover { background: #d9a92e; color: #0d1b2a; }

@media (max-width: 991px) {
    .md-kartu, .md-wa { padding: 24px; }
    /* Dua pilihan menumpuk di layar sempit, jadi perlu jarak antarkeduanya. */
    .md-modal .md-pilih { height: auto; }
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

            {{-- Pada peramban tanpa JavaScript modalnya tidak pernah terbuka,
                 jadi isi terpentingnya diulang di sini dalam bentuk sebaris. --}}
            @if (session('success'))
                <noscript>
                    <div class="md-pesan md-pesan-sukses">
                        Lanjutkan pendaftaran di
                        <a href="{{ config('pendaftaran.portal') }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::after(config('pendaftaran.portal'), '://') }}</a>,
                        dan isi kode referral <strong>{{ \App\Support\Referral::kode() }}</strong>
                        {{ \App\Support\Referral::waktuIsi() }}.
                    </div>
                </noscript>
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
                                     membuat orang mengetik lebih lama dari yang perlu.

                                     Bukan type="number": ia menolak membaca selectionStart,
                                     sehingga kursor tidak bisa dikembalikan ke tempatnya setelah
                                     penyaringan di bawah - dan ia juga memunculkan tombol
                                     naik-turun yang tidak ada gunanya pada nomor telepon.

                                     Tanpa pattern="[0-9]*" dengan sengaja: pengunjung yang
                                     JavaScript-nya mati dan menempel "+62 812 3456 7890" akan
                                     dihadang peramban, padahal server menerima bentuk itu.

                                     data-hanya-angka ditangani partials/penyaring-angka.blade.php,
                                     yang disertakan dari layout. --}}
                                <input type="tel" id="telepon" name="telepon" inputmode="numeric"
                                       class="md-kolom @error('telepon') md-salah @enderror"
                                       value="{{ old('telepon') }}"
                                       placeholder="0812 3456 7890" required maxlength="25"
                                       data-hanya-angka>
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

{{-- Dua jalan sesudah formulir terkirim: daftar sendiri sekarang, atau chat
     admin kalau tidak ingin menunggu ditelepon.

     Dirender di setiap kunjungan tetapi hanya dibuka otomatis ketika ada pesan
     sukses - penandanya data-buka-otomatis di bawah. Orang yang baru membuka
     halaman belum punya alasan diarahkan keluar dari situs: mengirimnya ke
     portal lebih dulu melepas satu-satunya kesempatan mendapatkan kontaknya.

     Diletakkan di luar <section> supaya tidak bersarang di dalam pembungkus
     bergaya. Modal Bootstrap memakai position:fixed, dan leluhur yang punya
     transform atau filter akan menjadikannya titik acuan baru - modalnya lalu
     terpotong atau melayang di tempat yang salah.

     Kedua pilihan dibuat setara: tingginya sama dan tombolnya rata di dasar,
     sebab yang satu belum tentu lebih baik dari yang lain. Mana yang lebih
     sering dipilih dijawab angka, bukan tata letak - karena itu masing-masing
     membawa data-aksi sendiri.

     Nominalnya DIAMBIL dari config/referral.php, tidak ditulis ulang. Yang
     disebut cuma totalnya, tetapi kedua penyusunnya tetap dinamai - potongan
     UKT dibayar UNSIA, cashback dibayar UNSIA Story. Menyebutnya "potongan UKT
     600 ribu" saja membuat pendaftar menagih seluruh jumlah itu di loket
     kampus, lalu ditolak di sana.

     Dijaga MintaDihubungiTest. --}}
<div class="modal fade md-modal" id="md-modal-lanjut" tabindex="-1"
     aria-labelledby="md-modal-judul" aria-hidden="true"
     data-lanjut-pmb @if (session('success')) data-buka-otomatis @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="md-modal-judul">Permintaan terkirim &mdash; mau lanjut sekarang?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <p>
                    Tim kami tetap akan menghubungi Anda pada rentang waktu yang dipilih.
                    Kalau tidak ingin menunggu, pilih salah satu:
                </p>

                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="md-pilih">
                            <h6>
                                <i class="fa-solid fa-graduation-cap" style="color: #f0c040; margin-right: 6px;"></i>
                                Lanjut daftar ke {{ \Illuminate\Support\Str::after(config('pendaftaran.portal'), '://') }}
                            </h6>

                            {{-- Waktu pengisian dan keterangan jalurnya dibaca
                                 dari config/referral.php, tidak ditulis di sini.
                                 Kalimat yang sama pernah berdiri sendiri-sendiri
                                 di lima halaman dan kelimanya salah bersamaan. --}}
                            <p style="margin-bottom: 8px;">
                                Isi kode referral
                                <strong style="color: #f0c040;">{{ \App\Support\Referral::waktuIsi() }}</strong>:
                            </p>

                            <ul class="md-lanjut-kode">
                                @foreach (\App\Support\Referral::jalur() as $kode => $keterangan)
                                    <li><b>{{ $kode }}</b> &mdash; {{ $keterangan }}</li>
                                @endforeach
                            </ul>

                            <p>
                                Potongan UKT + cashback total
                                <strong>{{ \App\Support\Referral::rupiah(\App\Support\Referral::totalManfaat()) }}</strong>,
                                plus kesempatan mengikuti seleksi
                                <a href="{{ route('bantuan-pendidikan') }}">{{ config('bantuan.nama') }}</a>.
                            </p>

                            <div class="md-pilih-aksi">
                                <a href="{{ config('pendaftaran.portal') }}" target="_blank" rel="noopener"
                                   class="md-lanjut-tombol" data-aksi="klik_lanjut_daftar_pmb">
                                    Buka Portal Pendaftaran
                                    <i class="fa-solid fa-arrow-up-right-from-square" style="margin-left: 6px; font-size: 13px;"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="md-pilih">
                            <h6>
                                <i class="fa-brands fa-whatsapp" style="color: #25d366; margin-right: 6px;"></i>
                                Tidak ingin menunggu?
                            </h6>

                            <p>
                                Chat kami sekarang. Pertanyaan soal jalur masuk,
                                biaya, dan kode referral dijawab langsung &mdash; tanpa perlu menunggu
                                giliran ditelepon.
                            </p>

                            <div class="md-pilih-aksi">
                                <a href="https://wa.me/{{ config('kontak.cs.wa') }}?text={{ rawurlencode('Halo Admin UNSIA Story, saya baru mengisi formulir Minta Dihubungi dan ingin bertanya tentang kuliah di UNSIA.') }}"
                                   target="_blank" rel="noopener"
                                   class="md-wa-tombol" style="display: block; text-align: center; padding: 13px 24px; font-size: 15px;"
                                   data-aksi="klik_chat_wa_sekarang">
                                    <i class="fa-brands fa-whatsapp" style="margin-right: 6px;"></i>
                                    Chat WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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

    {{-- Perilaku modal dua pilihan. Di halaman ini saja, karena modalnya pun
         hanya ada di sini. --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.querySelector('[data-lanjut-pmb]');

        if (! modal) {
            return;
        }

        /* Tiap pilihan mengirim peristiwanya sendiri ke Google Analytics,
           dinamai dari data-aksi supaya namanya tidak ditulis dua kali di
           tempat berbeda. Inilah yang menjawab berapa banyak yang memilih
           mendaftar sendiri dan berapa yang memilih chat - outbound click
           bawaan GA4 hanya tahu domain tujuan, sehingga tombol portal di sini
           menumpuk bersama 20 tombol PMB lain di situs. */
        modal.querySelectorAll('[data-aksi]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                if (typeof gtag === 'function') {
                    gtag('event', tombol.dataset.aksi, {
                        event_category: 'Pendaftaran',
                        event_label: 'Minta Dihubungi'
                    });
                }
            });
        });

        if (! modal.hasAttribute('data-buka-otomatis')) {
            return;
        }

        /* Bootstrap dimuat dari partials/footer.blade.php, yang berada sesudah
           bagian konten. Di dalam DOMContentLoaded skrip itu sudah dijalankan,
           jadi bootstrap sudah ada di sini - diperiksa tetap, supaya halaman
           tidak melempar galat kalau berkasnya gagal termuat. */
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });
    </script>
@endsection

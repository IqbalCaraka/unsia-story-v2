@extends('layouts.app')

@section('title', 'UNSIA Story - Kuliah Online Universitas Siber Asia | Kode Referral unsia.my.id')
@section('description', 'Mitra pemasaran UNSIA. Gunakan kode referral unsia.my.id untuk potongan UKT Rp600.000. Info pendaftaran, prodi, dan promo kuliah online.')
@section('og_image', asset('assets/images/og-image.jpg'))

@section('styles')
<style>
/* Bagian "Kuliah Online dari Mana Aja" — poster di kiri, keterangan di kanan.
   Seluruh aturan di sini dibatasi ke .ab_one, bukan mengubah style.css tema,
   supaya halaman lain yang memakai kelas yang sama tidak ikut berubah. */

/* Kedua kolom disejajarkan di tengah secara tegak. Tanpa ini poster menempel
   ke atas sementara kolom kanan jauh lebih tinggi, sehingga separuh bawah sisi
   kiri kosong melompong — itu yang membuat tata letaknya terlihat berat
   sebelah. */
.ab_one > .container > .row {
    align-items: center;
}

/* Poster dibiarkan mengisi lebar kolomnya, dengan batas atas supaya tidak
   mendominasi di layar lebar. Sebelumnya tingginya yang dibatasi, sehingga di
   kolom selebar apa pun ia tetap kecil dan menyisakan ruang kosong di
   sampingnya. */
.ab_one .ab_img img {
    width: 100%;
    max-width: 440px;
    height: auto;
    border-radius: 14px;
    box-shadow: 0 10px 34px rgba(13, 27, 42, .16);
}

/* Paragraf tema dipatok 70% lebar. Di kolom yang sudah sempit, itu membuat
   barisnya patah terlalu dini dan tepi kanannya compang-camping. */
.ab_one .abmv p {
    width: auto;
}

/* Ikon di dalam daftar JANGAN ikut dijadikan lingkaran.

   Tema memberi `.abmv i` lingkaran 80x80 yang di-float — maksudnya untuk ikon
   besar di samping judul. Aturan itu menyambar juga setiap ikon di dalam
   daftar rincian, sehingga tanda centang kecil berubah menjadi bulatan abu
   raksasa yang mendorong teksnya ke mana-mana.

   Ikonnya ditempatkan mutlak di tepi kiri dan teksnya diberi lekukan sepadan,
   bukan dijadikan flex: isi tiap baris adalah kalimat bercampur STRONG, dan
   flex akan memecah tiap potongannya menjadi item tersendiri sehingga
   kalimatnya tidak lagi membungkus sebagaimana mestinya. */
.ab_one .abmv ul li {
    position: relative;
    padding-left: 24px;
    line-height: 1.7;
}

.ab_one .abmv ul li i {
    position: absolute;
    left: 0;
    top: .5em;
    float: none;
    width: auto;
    height: auto;
    margin: 0;
    background: none;
    border-radius: 0;
    line-height: 1;
    font-size: 15px;
}

@media (max-width: 991px) {
    /* Bertumpuk: poster di atas, keterangan di bawah, keduanya di tengah. */
    .ab_one .ab_img { margin-bottom: 30px; }
    .ab_one .ab_img img { max-width: 360px; }
}

/* =====================================================================
   TOMBOL AJAKAN DI HERO

   Sebelumnya di sini hanya ada satu tombol, "Info Selengkapnya", menuju
   halaman Tentang. Itu berarti satu-satunya tombol yang terlihat sebelum
   pengunjung menggulir justru membawanya MENJAUH dari cara menghubungi kita.
   WhatsApp dan Minta Dihubungi hanya ada di dalam menu hamburger, dan bar
   kontak atas yang memuat nomor WhatsApp disembunyikan tema di layar <=960px
   (style.css baris 425) — jadi di ponsel keduanya praktis tidak ada.

   Sekarang: WhatsApp sebagai tombol utama, Minta Dihubungi sebagai tombol
   kedua, dan "Info selengkapnya" turun menjadi tautan teks biasa. Urutan itu
   mengikuti seberapa cepat pengunjung dapat jawaban — WhatsApp langsung,
   formulir menunggu dihubungi, halaman Tentang membaca sendiri.

   SELURUH ATURAN DI SINI DIBATASI KE BERANDA, bukan diubah di style.css tema,
   supaya halaman lain yang memakai kelas .home_bg dan .home_content tidak
   ikut berubah.
   ===================================================================== */
/* Label pemilik situs di atas judul.

   Dulu sebuah pil berisi dua kata, digayakan lewat atribut style sebaris.
   Isinya kini satu kalimat penuh, dan kalimat sepanjang itu tidak muat dalam
   satu baris di ponsel — jadi gayanya pindah ke sini, tempat media query
   boleh ikut bicara.

   letter-spacing diturunkan dari 2px ke 1px dan sudutnya dari 20px ke 12px.
   Keduanya cocok untuk pil dua kata; pada kotak yang boleh patah dua baris,
   jarak huruf selebar itu membuat barisnya melar tanpa guna, dan sudut
   sebulat itu membuat baris keduanya terlihat seperti ekor yang menempel. */
.hero_label {
    display: inline-block;
    max-width: 100%;
    background: #f0c040;
    color: #0d1b2a;
    font-weight: 700;
    font-size: 12px;
    letter-spacing: 1px;
    line-height: 1.55;
    text-transform: uppercase;
    padding: 6px 15px;
    border-radius: 12px;
    margin-bottom: 15px;
}

.hero_aksi {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
}

.hero_aksi a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    text-decoration: none;
    transition: .25s;
}

.hero_aksi__wa,
.hero_aksi__form {
    padding: 13px 24px;
    border-radius: 100px;
    font-weight: 700;
    font-size: 16px;
    border: 2px solid transparent;
}

.hero_aksi__wa {
    background: #25D366;
    color: #fff;
    box-shadow: 0 6px 18px rgba(37, 211, 102, .32);
}

.hero_aksi__wa:hover,
.hero_aksi__wa:focus {
    background: #1da851;
    color: #fff;
}

.hero_aksi__form {
    background: #fff;
    color: #1a2d62;
    border-color: #2c7aff;
}

.hero_aksi__form:hover,
.hero_aksi__form:focus {
    background: #2c7aff;
    color: #fff;
}

.hero_aksi__lanjut {
    color: #1a2d62;
    font-weight: 600;
    font-size: 15px;
    padding: 6px 2px;
    border-bottom: 1px solid rgba(26, 45, 98, .35);
}

.hero_aksi__lanjut:hover,
.hero_aksi__lanjut:focus {
    color: #2c7aff;
    border-bottom-color: #2c7aff;
}

/* ---------------------------------------------------------------------
   Hero di layar sempit: tombolnya harus terlihat TANPA menggulir.

   PITANYA DIMULAI DARI 992px, BUKAN DARI LEBAR PONSEL. Dua angka tema
   bertabrakan di sana: col-lg-6 berhenti berlaku di bawah 992px sehingga
   kolom teksnya menyempit, sementara judulnya baru mengecil dari 80px ke 60px
   di bawah 960px dan berhenti di situ. Hasilnya, di seluruh pita 576-991px
   judul 60px/70px patah menjadi empat baris di dalam kolom selebar ~370px,
   dan tombolnya terdorong sekitar 790px dari atas — ratusan piksel di bawah
   garis lipatan tablet mana pun.

   Di 360px keadaannya lebih parah lagi: 150px padding, judul empat baris,
   paragraf dengan margin bawah 40px, sehingga tombolnya mulai sekitar 550px
   dari atas pada layar yang tinggi tampilannya sekitar 560-600px.

   Dua tingkat, bukan satu. Judul 34px pantas untuk ponsel tetapi terlihat
   kerdil di tablet, dan tablet punya ruang tegak lebih banyak untuk dipakai.

   Yang dipangkas hanya padding, ukuran judul, dan jarak paragraf. Tidak ada
   isi yang dihilangkan.
   --------------------------------------------------------------------- */
@media (max-width: 991.98px) {
    .home_content { padding-top: 110px; }

    .home_content h1 {
        font-size: 42px;
        line-height: 50px;
        margin-bottom: 16px;
    }

    .home_content p {
        font-size: 16px;
        margin-bottom: 24px;
    }

    /* Melebar penuh dan bertumpuk: di pita ini kolomnya terlalu sempit untuk
       dua pil berdampingan, dan sasaran ketuk selebar kolom jauh lebih mudah
       dikenai jempol daripada dua pil yang masing-masing tinggal separuhnya. */
    .hero_aksi { gap: 10px; }

    .hero_aksi__wa,
    .hero_aksi__form {
        flex: 1 1 100%;
        padding: 14px 20px;
    }

    /* Tetap di tengah, mengikuti kedua tombol di atasnya. Garis bawah
       .hero_aksi__lanjut diganti garis bawah teks biasa: pada tautan selebar
       kolom, garis setebal kotaknya terbaca sebagai pemisah bagian, bukan
       sebagai tautan. */
    .hero_aksi__lanjut {
        flex: 1 1 100%;
        border-bottom: 0;
        text-decoration: underline;
    }
}

/* ---------------------------------------------------------------------
   Tinggi hero mengikuti isinya, bukan dipatok mati.

   Tema memberi .home_bg tinggi TEPAT 700px sekaligus overflow:hidden. Selama
   isinya hanya satu tombol, itu tidak pernah terasa. Begitu ajakannya menjadi
   tiga dan barisnya membungkus, baris terakhir — "Info selengkapnya" — jatuh
   di luar 700px dan terpotong rapi di tengah hurufnya, tanpa bilah gulir atau
   tanda apa pun bahwa ada yang hilang.

   min-height, bukan height. Patokan 700px tetap dipegang selama isinya lebih
   pendek, jadi tampilan aslinya tidak berubah — tetapi isi yang lebih panjang
   sekarang mendorong bagiannya melebar ke bawah alih-alih terpotong. Itu juga
   berarti perubahan teks apa pun di kemudian hari, termasuk judul yang lebih
   panjang atau tombol keempat, tidak bisa lagi diam-diam memakan isinya
   sendiri.

   Maskotnya tidak terpengaruh: ia position:absolute dengan bottom:0, jadi
   tetap menempel ke dasar bagian ini berapa pun tingginya.
   --------------------------------------------------------------------- */
.home_bg {
    height: auto;
    min-height: 700px;
    padding-bottom: 40px;
}

/* ---------------------------------------------------------------------
   Di layar lebar, menu + hero PAS SATU LAYAR.

   Patokan 700px tema ditambah tinggi menu di atasnya melewati tinggi layar
   kebanyakan laptop, jadi gambar hero-nya sendiri sudah menuntut gulir
   sebelum pengunjung melihat apa pun yang lain.

   partials/navbar membuka .top_header_banner dan layouts/app menutupnya tepat
   setelah hero, jadi pembungkus itu berisi MENU DAN HERO SAJA — tidak ada isi
   lain yang ikut terseret. Keduanya dijadikan kolom flex setinggi satu layar,
   lalu hero-nya mengambil sisa ruang berapa pun yang ditinggalkan menu. Tidak
   ada angka tinggi menu yang ditulis tangan di sini; kalau menunya suatu saat
   bertambah tinggi, hero menyesuaikan sendiri.

   flex: 1 0 auto, BUKAN 1 1 auto. Nol di tengah berarti hero boleh melar
   melebihi jatahnya kalau isinya memang lebih tinggi — pada layar yang pendek
   itu yang mencegahnya terpotong lagi oleh overflow:hidden.

   100svh disebut sesudah 100vh sebagai penimpa. Di ponsel, 100vh dihitung
   seolah bilah alamat peramban sedang tersembunyi, sehingga bagiannya selalu
   lebih tinggi daripada yang benar-benar terlihat. Peramban lama yang belum
   mengenal svh cukup mengabaikan baris keduanya.
   --------------------------------------------------------------------- */
@media (min-width: 992px) {
    .top_header_banner {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        min-height: 100svh;
    }

    .home_bg {
        flex: 1 0 auto;
        min-height: 0;
    }

    /* Judul dinaikkan: 150px bawaan tema menyisakan ruang kosong selebar
       layar di atas badge, sementara tombolnya berdesakan di bawah. */
    .home_content { padding-top: 90px; }

    /* Ukuran judul mengikuti lebar layar, bukan dipatok 80px.

       Lebar kolomnya tidak turun mulus: .container tema melebar bertingkat,
       sehingga pada 1366px — lebar laptop paling umum — kolom judul hanya
       ~570px dan judul 80px patah menjadi TIGA baris, bukan dua. Satu baris
       tambahan setinggi 90px itu saja sudah cukup mendorong tombolnya keluar
       dari layar pada laptop yang tingginya 768px.

       Batasnya diturunkan dari 80px ke 64px sewaktu judulnya diganti menjadi
       "Kuliah Sambil Kerja? Di UNSIA Bisa." Judul lama hanya 28 huruf dan muat
       dua baris pada 80px; yang baru 35 huruf dan patah menjadi TIGA baris,
       menyisakan satu kata sendirian di baris terakhir. Angka ini dipilih
       supaya "Kuliah Sambil Kerja?" tetap utuh dalam satu baris di seluruh
       lebar layar yang masuk pita ini.

       line-height dibuat nisbi (1.12), bukan 90px mati, supaya ia ikut
       mengecil bersama hurufnya. Dengan angka mati, judul 56px akan punya
       jarak antarbaris selonggar judul 80px. */
    .home_content h1 {
        font-size: clamp(42px, 3.8vw, 64px);
        line-height: 1.12;
        margin-bottom: 16px;
    }

    .home_content p { margin-bottom: 32px; }

    /* Maskot tidak boleh lebih tinggi daripada hero yang memuatnya.

       Tingginya dipatok 650px lewat atribut style di HTML-nya. Begitu hero
       mengikuti tinggi layar, pada laptop berlayar pendek jatah hero turun di
       bawah 650px — dan karena maskotnya ditempel ke DASAR bagian ini,
       kelebihannya terpotong dari ATAS: kepalanya hilang.

       top:0 memberi .home_me_img tinggi penuh hero (sebelumnya hanya bottom:0,
       sehingga tingginya mengikuti gambar). align-items:flex-end menjaga
       maskotnya tetap berdiri di dasar. !important wajib di sini: lawannya
       atribut style sebaris, yang tidak bisa dikalahkan selector mana pun.

       Kedua lencana "7500+ Active student" di dalamnya display:none sejak
       lama, jadi mengubah pembungkusnya menjadi flex tidak menggeser apa pun
       yang terlihat. */
    .home_me_img {
        top: 0;
        display: flex;
        align-items: flex-end;
    }

    .home_me_img img {
        max-height: 100% !important;
    }
}

/* ---------------------------------------------------------------------
   Maskot disembunyikan di bawah 576px, bukan 481px seperti bawaan tema.

   576px adalah titik Bootstrap berhenti menyandingkan kedua kolom: penandanya
   col-sm-6, dan "sm" berlaku mulai 576px ke atas. Di bawah itu kolom teks
   melebar penuh — sementara maskotnya tetap position:absolute di kanan bawah,
   jadi ia MENUMPUK di atas paragraf dan tombol alih-alih berdampingan.

   Tema menyembunyikannya di 480px (style.css baris 820), menyisakan celah
   481-575px tempat tumpang tindih itu terjadi. Celah itu bukan lebar yang
   aneh: ponsel dalam posisi mendatar dan sebagian tablet kecil mendarat tepat
   di sana. Cacatnya sudah ada sejak dulu, hanya kurang kentara sewaktu di
   bawah paragraf cuma ada satu tombol kecil.

   Kolom gambarnya sendiri dibiarkan — yang disembunyikan hanya isinya, dan
   kolom kosong setinggi nol tidak menyisakan apa pun di layar.
   --------------------------------------------------------------------- */
@media (max-width: 575.98px) {
    .home_me_img { display: none; }

    /* Labelnya pasti patah dua baris di lebar ini, jadi hurufnya dikecilkan
       supaya patahnya di tempat yang wajar dan tidak menyisakan satu kata
       sendirian di baris kedua. */
    .hero_label {
        font-size: 10px;
        letter-spacing: .5px;
        padding: 6px 12px;
    }

    /* Judul dan padding dipangkas satu tingkat lagi. Ukuran tablet terlihat
       berdesakan di lebar ini, dan ruang tegak ponsel jauh lebih sempit. */
    .home_content { padding-top: 90px; }

    .home_content h1 {
        font-size: 34px;
        line-height: 42px;
    }

    /* Tinggi minimumnya ikut dilepas. Tanpa maskot, 700px hanya menyisakan
       ruang kosong di bawah tombol — dan ruang kosong itulah yang mendorong
       bagian berikutnya keluar dari layar. */
    .home_bg {
        min-height: 0;
        padding-bottom: 45px;
    }
}
</style>
@endsection

@section('hero')
<section id="home" class="home_bg">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 col-sm-6 col-xs-12">
                <div class="home_content">
                    {{-- Label ini menyatakan SIAPA pemilik situs ini: mitra
                         pemasaran, bukan kampusnya. Pernyataan itu berdiri
                         paling atas, sebelum judul dan sebelum tombol apa pun,
                         karena pengunjung yang mengira sedang berada di situs
                         resmi UNSIA akan salah menafsirkan seluruh isi
                         halaman ini.

                         Gayanya pindah ke blok <style> di atas, bukan lagi
                         atribut style sebaris: teksnya cukup panjang untuk
                         patah dua baris di ponsel, dan penanganan itu butuh
                         media query yang tidak bisa ditulis sebaris. --}}
                    <span class="hero_label">UNSIA Story — Mitra Pemasaran Universitas Siber Asia</span>
                    <h1>Kuliah Sambil Kerja? Di UNSIA Bisa.</h1>
                    {{-- Kalimatnya sengaja pendek dan mengarah ke tombol di
                         bawahnya, bukan mendaftar isi situs. Versi sebelumnya
                         menyebut tiga hal sekaligus lalu ditutup "No ribet,
                         langsung action!" — tiga baris yang mendorong tombolnya
                         turun, dan tidak satu pun menjawab pertanyaan yang
                         sebenarnya ada di kepala orang yang baru mendarat di
                         sini. --}}
                    <p>Bingung pilih jurusan, mikirin biaya, atau belum paham cara daftarnya? Tanya aja, kami bantu sampai jelas.</p>
                </div>
                {{-- Tautan WhatsApp-nya tercatat sebagai konversi Google Ads
                     tanpa kode tambahan: pendengar klik di partials/footer
                     menangkap setiap tautan yang mengandung wa.me. --}}
                <div class="home_btn hero_aksi">
                    <a href="https://wa.me/{{ config('kontak.cs.wa') }}?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20kuliah%20di%20UNSIA"
                       target="_blank" rel="noopener"
                       class="hero_aksi__wa">
                        <i class="fa-brands fa-whatsapp" style="font-size: 20px;" aria-hidden="true"></i>
                        Tanya via WhatsApp
                    </a>

                    <a href="{{ route('minta-dihubungi') }}" class="hero_aksi__form">
                        <i class="fa-solid fa-phone-volume" aria-hidden="true"></i>
                        Minta Dihubungi
                    </a>

                    <a href="{{ route('about') }}" class="hero_aksi__lanjut">
                        Info selengkapnya
                        <i class="fa-solid fa-arrow-right" style="font-size: 12px;" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <div class="col-lg-6 col-sm-6 col-xs-12">
                <div class="home_me_img">
                    <img src="{{ asset('assets/images/mascot-unsiro.webp') }}" class="img-fluid" alt="Maskot UNSIA" width="600" height="1300" style="max-height: 650px; width: auto; margin-left: 150px;" />
                    <div class="home_ps">
                        <img src="{{ asset('assets/images/icon/user2.svg') }}" alt="" />
                        <h2>7500+</h2>
                        <span>Active student</span>
                    </div>
                    <div class="home_ps2">
                        <img src="{{ asset('assets/images/icon/file2.svg') }}" alt="" />
                        <h2>4500+</h2>
                        <span>Online Course</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('content')

<!-- START INFO PENDAFTARAN -->
@php use App\Support\Pendaftaran; @endphp
<section style="padding: 50px 0 10px;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-12">
                <div style="background: linear-gradient(135deg, #0d1b2a 0%, #1a2d4a 100%); border-radius: 16px; padding: 35px 30px; color: #fff;">
                    <div class="row align-items-center">
                        <div class="col-lg-8 col-12">
                            <span style="display: inline-block; background: {{ Pendaftaran::sedangDibuka() ? '#2e7d32' : '#b0b0b0' }}; color: #fff; font-weight: 700; font-size: 12px; letter-spacing: 2px; padding: 5px 16px; border-radius: 20px; text-transform: uppercase; margin-bottom: 14px;">
                                {{ Pendaftaran::statusLabel() }}
                            </span>

                            <h2 style="color: #fff; font-size: 30px; font-weight: 700; margin-bottom: 6px;">
                                {{ Pendaftaran::nama() }}
                            </h2>
                            <p style="color: #f0c040; font-size: 19px; font-weight: 600; margin-bottom: 20px;">
                                <i class="fa-solid fa-calendar-days" style="margin-right: 8px;"></i>
                                {{ Pendaftaran::rentangTanggal() }}
                            </p>

                            <ul style="list-style: none; padding: 0; margin: 0; color: rgba(255,255,255,0.85); font-size: 15px; line-height: 2.1;">
                                <li>
                                    <i class="fa-solid fa-receipt" style="color: #f0c040; width: 22px;"></i>
                                    Biaya pendaftaran <strong style="color: #fff;">{{ Pendaftaran::biayaRupiah() }}</strong> (sekali bayar)
                                </li>
                                <li>
                                    <i class="fa-solid fa-globe" style="color: #f0c040; width: 22px;"></i>
                                    Pendaftaran melalui
                                    <a href="{{ Pendaftaran::portal() }}" target="_blank" style="color: #f0c040; font-weight: 600;">{{ Pendaftaran::portalLabel() }}</a>
                                </li>
                                <li>
                                    <i class="fa-solid fa-tags" style="color: #f0c040; width: 22px;"></i>
                                    Pakai kode referal <strong style="color: #f0c040; font-size: 17px;">unsia.my.id</strong>
                                    &rarr; total keuntungan <strong style="color: #fff;">Rp600.000</strong>
                                </li>
                            </ul>

                            <p style="color: rgba(255,255,255,0.6); font-size: 13px; line-height: 1.8; margin: 16px 0 0;">
                                Rp500.000 potongan UKT dari UNSIA + Rp100.000 cashback dari UNSIA Story, keduanya di semester 1.
                                Masukkan kodenya <strong style="color: rgba(255,255,255,0.85);">{{ \App\Support\Referral::waktuIsi() }}</strong>.
                                <a href="{{ route('referral') }}" style="color: #f0c040;">Pelajari kode referal</a>
                            </p>
                        </div>

                        <div class="col-lg-4 col-12 text-center text-lg-end" style="margin-top: 25px;">
                            <a href="{{ Pendaftaran::portal() }}" target="_blank"
                               style="display: inline-flex; align-items: center; gap: 10px; background: #f0c040; color: #0d1b2a; padding: 16px 30px; border-radius: 50px; text-decoration: none; font-weight: 700; font-size: 16px;">
                                Daftar Sekarang
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END INFO PENDAFTARAN -->

<!-- START OFFICIAL DIGITAL REPRESENTATIVE -->
<section style="padding: 60px 0;">
    <div class="container">
        <div class="row align-items-center justify-content-center text-center">
            <div class="col-lg-8 col-md-10 col-12">
                <div style="border: 2px solid rgba(0,0,0,0.1); border-radius: 12px; padding: 30px; background: rgba(0,0,0,0.03);">
                    <span style="display: inline-block; background: #f0c040; color: #0d1b2a; font-weight: 700; font-size: 13px; letter-spacing: 2px; padding: 5px 18px; border-radius: 20px; margin-bottom: 15px; text-transform: uppercase;">Mitra Pemasaran</span>
                    <h2 style="color: #0d1b2a; font-size: 28px; font-weight: 700; margin-bottom: 10px;">UNSIA Story — Universitas Siber Asia</h2>
                    <p style="color: rgba(0,0,0,0.6); font-size: 16px; margin: 0;">Situs ini dikelola secara independen sebagai mitra pemasaran Universitas Siber Asia. Situs resmi universitas: <a href="https://unsia.ac.id" target="_blank" style="color:#2c7aff;font-weight:600;">unsia.ac.id</a></p>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END OFFICIAL DIGITAL REPRESENTATIVE -->

<!-- START DOWNLOAD BROSUR -->
<section style="background: linear-gradient(135deg, #1a2d4a 0%, #0d1f3c 100%); padding: 40px 0;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 col-md-7 col-12">
                <h4 style="color: #f0c040; font-size: 14px; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 10px;">Brosur UNSIA</h4>
                <h2 style="color: #fff; font-size: 32px; font-weight: 700; margin-bottom: 15px;">Download Brosur Lengkap UNSIA 2026</h2>
                <p style="color: rgba(255,255,255,0.65); font-size: 16px; line-height: 1.7;">Dapatkan informasi lengkap mengenai program studi, biaya kuliah, fasilitas, dan keunggulan UNSIA dalam satu file brosur.</p>
            </div>
            <div class="col-lg-4 col-md-5 col-12 text-center text-md-end" style="margin-top: 20px;">
                {{-- Menuju halaman baca, bukan mengunduh langsung. Pengunjung yang
                     cuma ingin melihat isinya tidak perlu mengunduh 1,4 MB lebih dulu
                     lalu membukanya di aplikasi lain — tombol unduhnya tetap ada di
                     halaman itu bagi yang memang mau menyimpannya. --}}
                <a href="{{ route('brosur') }}" style="display: inline-flex; align-items: center; gap: 12px; background: #f0c040; color: #0d1b2a; padding: 16px 32px; border-radius: 50px; text-decoration: none; font-weight: 700; font-size: 16px;">
                    <i class="fa-solid fa-file-pdf" style="font-size: 22px;"></i>
                    Lihat Brosur
                </a>
            </div>
        </div>
    </div>
</section>
<!-- END DOWNLOAD BROSUR -->

<!-- START ABOUT US HOME ONE -->
<section class="ab_one section-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 col-sm-12 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
                <div class="ab_img text-center">
                    {{-- Poster PMB, menggantikan gambar maskot yang sebelumnya mengisi
                         tempat ini. Maskot tidak membawa informasi apa pun, sementara
                         bagian ini justru berisi nominal dan tanggal — jadi poster yang
                         menyebutkan angka yang sama jauh lebih berguna di sebelahnya.

                         Poster lama Poster-pendaftaran-UNSIA.png tidak dihapus, hanya
                         tidak lagi dipakai.

                         Nominalnya (potongan 500K + cashback 100K) harus selalu cocok
                         dengan config/referral.php. Poster adalah gambar, jadi tidak ikut
                         berubah sendiri saat config diubah — ganti berkasnya juga. --}}
                    {{-- Ukuran dan bayangannya diatur di blok gaya halaman ini, bukan
                         inline: aturan inline menang atas segalanya, sehingga penyesuaian
                         untuk layar sempit tidak akan pernah berlaku. --}}
                    <img src="{{ asset('assets/images/poster-pmb-genap-2026-2027.jpg') }}" class="img-fluid"
                         alt="Poster PMB UNSIA semester genap 2026/2027: UKT Rp3 juta per semester, potongan Rp500.000 dan cashback Rp100.000 dengan kode referal unsia.my.id"
                         width="880" height="1100" loading="lazy">
                </div>
            </div>
            <div class="col-lg-6 col-sm-12 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                <div class="ab_content">
                    <h2>Kuliah Online dari Mana Aja, Cocok Buat Kamu yang Kerja!</h2>
                    <p>UNSIA (Universitas Siber Asia) adalah kampus yang mendukung pembelajaran jarak jauh secara penuh. Cocok banget buat kamu yang ingin kuliah sambil kerja, tanpa harus datang ke kampus.</p>
                </div>
                <div class="abmv">
                    <i class="fa-solid fa-calendar-check"></i>
                    <h4>{{ Pendaftaran::nama() }} &mdash; {{ Pendaftaran::statusLabel() }}!</h4>
                    <p>Pendaftaran: <strong>{{ Pendaftaran::rentangTanggal() }}</strong>. Biaya daftar {{ Pendaftaran::biayaRupiah() }}. Daftar di <a href="{{ Pendaftaran::portal() }}" target="_blank" style="color: #2c7aff; font-weight: 600;">{{ Pendaftaran::portalLabel() }}</a></p>
                </div>
                <div class="abmv">
                    <i class="fa-solid fa-tags"></i>
                    <h4>UKT Rp3 Juta/Semester — Bisa Cicil 3x!</h4>
                    <p style="margin-bottom: 10px;">Gunakan kode referal <strong style="color: #2c7aff; font-size: 18px;">unsia.my.id</strong> untuk total manfaat <strong>Rp600.000</strong>, dengan rincian:</p>

                    <ul style="list-style: none; padding: 0; margin: 0 0 12px;">
                        <li style="margin-bottom: 6px;">
                            <i class="fa-solid fa-circle-check" style="color: #2e7d32; margin-right: 8px;"></i>
                            <strong>Rp500.000</strong> potongan UKT dari <strong>UNSIA</strong>
                        </li>
                        <li style="margin-bottom: 6px;">
                            <i class="fa-solid fa-circle-check" style="color: #2e7d32; margin-right: 8px;"></i>
                            <strong>Rp100.000</strong> cashback dari <strong>UNSIA Story</strong>
                        </li>
                    </ul>

                    <p style="margin-bottom: 8px;">Benefit lainnya:</p>

                    <ul style="list-style: none; padding: 0; margin: 0 0 10px;">
                        {{-- Paling atas atas permintaan pemilik. Besaran dan kuotanya
                             sengaja tidak disebut; yang dijanjikan hanya kesempatan
                             mengikuti seleksinya. --}}
                        <li style="margin-bottom: 6px;">
                            <i class="fa-solid fa-graduation-cap" style="color: #f0a000; margin-right: 8px;"></i>
                            Berkesempatan mengikuti seleksi <strong>Bantuan Pendidikan — UNSIA Story Support</strong> <em style="color:#777;">*s&amp;k berlaku</em>
                        </li>
                        <li style="margin-bottom: 6px;">
                            <i class="fa-solid fa-user-group" style="color: #e65100; margin-right: 8px;"></i>
                            Pendampingan grup di awal kuliah
                        </li>
                        <li style="margin-bottom: 6px;">
                            <i class="fa-solid fa-video" style="color: #7b1fa2; margin-right: 8px;"></i>
                            Webinar gratis
                        </li>
                        {{-- Benefit bantuan biaya pendidikan disembunyikan bersama seluruh
                             konten Bantuan Pendanaan. Lihat catatan di routes/web.php.
                        <li style="margin-bottom: 6px;">
                            <i class="fa-solid fa-trophy" style="color: #f0a000; margin-right: 8px;"></i>
                            Kesempatan memperoleh bantuan biaya pendidikan bagi mahasiswa berprestasi di semester 1
                        </li>
                        --}}
                    </ul>

                    <p style="margin: 0;">
                        <a href="{{ route('referral') }}" style="color: #2c7aff; font-weight: 600;">Pelajari kode referal selengkapnya</a>
                    </p>
                </div>
                <div class="abmv">
                    <i class="fa-brands fa-whatsapp"></i>
                    <h4>Ada Pertanyaan?</h4>
                    <p>Hubungi kami langsung via WhatsApp di <a href="https://wa.me/{{ config('kontak.cs.wa') }}" target="_blank" style="color: #25D366; font-weight: 600;">{{ config('kontak.cs.telepon') }}</a>, siap bantu kamu!</p>
                </div>
                <div class="cta_two">
                    <a href="https://pmb.unsia.ac.id" target="_blank" class="cta"><span>Daftar Sekarang</span>
                        <svg width="13px" height="10px" viewBox="0 0 13 10">
                            <path d="M1,5 L11,5"></path>
                            <polyline points="8 1 12 5 8 9"></polyline>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END ABOUT US HOME ONE -->

{{-- Ditaruh setelah blok UKT di atas, karena blok itu yang pertama menyebut
     angka potongan dan cashback — simulasi ini membuktikannya. --}}
@include('partials.simulasi-biaya')

<!-- START KEUNGGULAN UNSIA -->
<section class="tp_feature section-padding">
    <div class="container">
        <div class="section-title text-center">
            <h4>Kenapa UNSIA?</h4>
            <h2>Keunggulan Kuliah di UNSIA</h2>
        </div>
        <div class="row">
            <div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                <div class="single_tp">
                    <h3>100% Online</h3>
                    <i class="fa-solid fa-laptop"></i>
                    <p>Kuliah dari mana aja tanpa harus datang ke kampus. Fleksibel dan praktis.</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
                <div class="single_tp st_one">
                    <h3>Terakreditasi</h3>
                    <i class="fa-solid fa-certificate"></i>
                    <p>Kampus resmi terdaftar di Kemendikbud dengan ijazah yang diakui negara.</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s" data-wow-offset="0">
                <div class="single_tp st_two">
                    <h3>Biaya Terjangkau</h3>
                    <i class="fa-solid fa-wallet"></i>
                    <p>UKT Rp3 juta/semester, cicil 3x. Potongan Rp500rb dari UNSIA + cashback Rp100rb dari UNSIA Story, keduanya di semester pertama!</p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.4s" data-wow-offset="0">
                <div class="single_tp st_three">
                    <h3>Sambil Kerja</h3>
                    <i class="fa-solid fa-briefcase"></i>
                    <p>Jadwal fleksibel, cocok buat kamu yang kuliah sambil kerja atau berbisnis.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END KEUNGGULAN UNSIA -->

<!-- START LAYANAN UNSIA -->
<section class="topic_content_p2 section-padding">
    <div class="container">
        <div class="section-title">
            <h4>Layanan Universitas Siber Asia</h4>
            <h2>Akses Layanan UNSIA dengan Mudah</h2>
        </div>
        <div class="row">
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_one">
                    <i class="fa-solid fa-laptop-code" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="http://kuliah.unsia.ac.id/" target="_blank">LMS</a></h2>
                    <span>Pembelajaran Online</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_two">
                    <i class="fa-solid fa-graduation-cap" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="https://akademik.unsia.ac.id/gate/login" target="_blank">SIAKAD</a></h2>
                    <span>Sistem Akademik</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_three">
                    <i class="fa-solid fa-book-open" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="https://cyberlibrary.unsia.ac.id/" target="_blank">Digital Library</a></h2>
                    <span>Perpustakaan Digital</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_four">
                    <i class="fa-solid fa-comments" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="http://konseling.unsia.ac.id/" target="_blank">E-Counseling</a></h2>
                    <span>Konsultasi Psikolog</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_five">
                    <i class="fa-solid fa-file-lines" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="http://jurnas.unsia.ac.id/" target="_blank">OJS</a></h2>
                    <span>Jurnal Penelitian</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_six">
                    <i class="fa-solid fa-microscope" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="https://sippm.unsia.ac.id/" target="_blank">SIPPM</a></h2>
                    <span>Penelitian &amp; PKM</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_seven">
                    <i class="fa-solid fa-calendar-days" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="https://unsia.ac.id/kalender-akademik/" target="_blank">Kalender</a></h2>
                    <span>Kalender Akademik</span>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_tca sc_eight">
                    <i class="fa-solid fa-calendar-check" style="font-size: 30px; margin-bottom: 10px;"></i>
                    <h2><a href="http://event.unsia.ac.id/" target="_blank">Event</a></h2>
                    <span>Event &amp; Webinar</span>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END LAYANAN UNSIA -->

<!-- START ALUR PENDAFTARAN -->
<section class="section-padding" style="background: linear-gradient(135deg, #0d1b2a 0%, #1a2d4a 100%);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5 col-md-6 col-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0" style="margin-bottom: 30px;">
                {{-- width:auto WAJIB ditulis bersama max-height.

                     Atribut width dan height memesan tempat gambar sebelum ia
                     dimuat, tapi atribut itu membuat lebarnya pasti — bukan auto.
                     Aturan CSS yang menjaga rasio saat max-height memotong tinggi
                     hanya berlaku untuk lebar yang auto, sehingga tanpa baris ini
                     tingginya terpotong sementara lebarnya tetap, dan posternya
                     melar ke samping. --}}
                <img src="{{ asset('assets/images/alur-pendaftaran-web.jpg') }}" class="img-fluid" alt="Alur Pendaftaran Mahasiswa Baru UNSIA" width="800" height="1200" loading="lazy" style="border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); max-height: 600px; width: auto;">
            </div>
            <div class="col-lg-7 col-md-6 col-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
                <h4 style="color: #f0c040; font-size: 14px; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 10px;">Alur Pendaftaran</h4>
                <h2 style="color: #fff; font-size: 32px; font-weight: 700; margin-bottom: 20px;">Langkah Mudah Jadi Mahasiswa Baru UNSIA</h2>
                <div style="color: rgba(255,255,255,0.75); font-size: 15px; line-height: 2;">
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">1</span> Pilih jalur pendaftaran di <strong>pmb.unsia.ac.id</strong></p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">2</span> Isi data diri &amp; lengkapi informasi kamu</p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">3</span> Bayar biaya pendaftaran <strong>Rp175.000</strong></p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">4</span> Login ke akun PMB, cek ID &amp; PIN dari email</p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">5</span> Isi biodata lengkap, lalu masukkan kode referral <strong style="color: #f0c040;">unsia.my.id</strong> — potongan UKT <strong>Rp600.000</strong>!</p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">6</span> Ikuti tes online (CBT)</p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">7</span> Tunggu hasil seleksi 2–5 hari</p>
                    <p><span style="background: #f0c040; color: #0d1b2a; font-weight: 700; padding: 2px 10px; border-radius: 5px; margin-right: 10px;">8</span> Daftar ulang &amp; bayar UKT — sebesar <strong>Rp3.000.000/semester</strong> (bisa dicicil 3x)</p>
                </div>
                <div style="margin-top: 25px; display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="https://pmb.unsia.ac.id" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; background: #f0c040; color: #0d1b2a; padding: 14px 28px; border-radius: 50px; text-decoration: none; font-weight: 700; font-size: 15px;">
                        <i class="fa-solid fa-arrow-right"></i> Daftar Sekarang
                    </a>
                    <a href="https://wa.me/{{ config('kontak.cs.wa') }}?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20pendaftaran%20UNSIA" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; background: #25D366; color: #fff; padding: 14px 28px; border-radius: 50px; text-decoration: none; font-weight: 700; font-size: 15px;">
                        <i class="fa-brands fa-whatsapp"></i> Tanya via WA
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END ALUR PENDAFTARAN -->

<!-- START PROGRAM STUDI -->
<section class="marketing_content_area section-padding">
    <div class="container">
        <div class="section-title">
            <h4>Program Studi</h4>
            <h2>Pilih Jurusan yang Cocok Buat Kamu</h2>
        </div>
        <div class="row">
            @php
                $prodiList = [
                    ['slug' => 'sistem-informasi', 'nama' => 'Sistem <br />Informasi', 'icon' => 'fa-database', 'desc' => 'Pelajari cara mengelola data dan teknologi informasi untuk mendukung keputusan bisnis.'],
                    ['slug' => 'informatika', 'nama' => 'Informatika', 'icon' => 'fa-code', 'desc' => 'Kuasai pemrograman, algoritma, dan pengembangan software dari nol sampai mahir.'],
                    ['slug' => 'manajemen', 'nama' => 'Manajemen', 'icon' => 'fa-chart-line', 'desc' => 'Bangun skill kepemimpinan, strategi bisnis, dan manajemen organisasi modern.'],
                    ['slug' => 'akuntansi', 'nama' => 'Akuntansi', 'icon' => 'fa-calculator', 'desc' => 'Pelajari akuntansi keuangan, audit, dan perpajakan untuk karir profesional.'],
                    ['slug' => 'komunikasi', 'nama' => 'Komunikasi', 'icon' => 'fa-bullhorn', 'desc' => 'Dalami ilmu komunikasi, media digital, dan public relations di era modern.'],
                    ['slug' => 'teknologi-informasi', 'nama' => 'Teknologi <br />Informasi', 'icon' => 'fa-network-wired', 'desc' => 'Kuasai jaringan, keamanan siber, dan infrastruktur IT untuk dunia kerja.'],
                ];
            @endphp
            @foreach ($prodiList as $i => $prodi)
                <div class="col-lg-4 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.{{ $i + 1 }}s" data-wow-offset="0">
                    <div class="single_feature_one">
                        <div class="sf_top">
                            <i class="fa-solid {{ $prodi['icon'] }}"></i>
                            <h2><a href="{{ route('prodi', $prodi['slug']) }}">{!! $prodi['nama'] !!}</a></h2>
                        </div>
                        <p>{{ $prodi['desc'] }}</p>
                        <a href="{{ route('prodi', $prodi['slug']) }}">Info Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
<!-- END PROGRAM STUDI -->

<!-- START VIDEO -->
<section class="section-padding" style="background: #f8f9fa;">
    <div class="container">
        <div class="section-title text-center">
            <h4>Platform Kuliah Online Terbaik</h4>
            <h2>Kenalan Lebih Dekat dengan UNSIA</h2>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-10 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
                <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 12px; box-shadow: 0 5px 30px rgba(0,0,0,0.15);">
                    <iframe src="https://www.youtube-nocookie.com/embed/vV8lFCaQaAY?rel=0&origin=null" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;" allowfullscreen></iframe>
                </div>
            </div>
        </div>
        <div class="row justify-content-center" style="margin-top: 30px;">
            <div class="col-lg-8 text-center">
                <p style="color: #555; font-size: 16px; line-height: 1.7;">UNSIA adalah universitas siber pertama di Indonesia yang menyelenggarakan perkuliahan 100% online. Kuliah dari mana saja, kapan saja, dengan ijazah resmi diakui negara.</p>
                <a href="https://pmb.unsia.ac.id" target="_blank" class="cta" style="margin-top: 10px;"><span>Daftar Sekarang</span>
                    <svg width="13px" height="10px" viewBox="0 0 13 10">
                        <path d="M1,5 L11,5"></path>
                        <polyline points="8 1 12 5 8 9"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</section>
<!-- END VIDEO -->

<!-- START HUBUNGI KAMI -->
<section class="newsletter_area section-padding" id="minta-dihubungi">
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-lg-10 col-md-12">
                <div style="display:flex;gap:30px;align-items:stretch;flex-wrap:wrap;">
                    <!-- AJAKAN KE HALAMAN MINTA DIHUBUNGI -->
                    <div style="flex:1;min-width:300px;background:#fff;border-radius:14px;padding:35px;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;box-shadow:0 5px 25px rgba(0,0,0,0.08);">
                        <i class="fa-solid fa-headset" style="font-size:50px;color:#2c7aff;margin-bottom:15px;"></i>
                        <h3 style="font-size:20px;font-weight:700;color:#0d1b2a;margin-bottom:8px;">Minta Dihubungi</h3>
                        <p style="color:#666;font-size:14px;margin-bottom:20px;line-height:1.7;">Tinggalkan nama dan nomor kamu, lalu pilih kapan waktu yang pas untuk dihubungi. Tim kami yang menelepon.</p>
                        <a href="{{ route('minta-dihubungi') }}" style="display:inline-flex;align-items:center;gap:10px;background:#2c7aff;color:#fff;text-decoration:none;padding:15px 35px;font-size:16px;border-radius:50px;font-weight:700;transition:opacity 0.3s;" onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                            <i class="fa-solid fa-paper-plane" style="font-size:18px;"></i> Isi Form Permintaan
                        </a>
                        <p style="color:#999;font-size:12px;margin-top:12px;">Gratis &mdash; tanpa biaya apa pun</p>
                    </div>
                    <!-- TOMBOL WA -->
                    <div style="flex:1;min-width:300px;background:linear-gradient(135deg,#0d1b2a,#1a2d4a);border-radius:14px;padding:35px;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;">
                        <i class="fa-brands fa-whatsapp" style="font-size:50px;color:#25D366;margin-bottom:15px;"></i>
                        <h3 style="color:#fff;font-size:20px;font-weight:700;margin-bottom:8px;">Mau Langsung Chat?</h3>
                        <p style="color:rgba(255,255,255,0.7);font-size:14px;margin-bottom:20px;line-height:1.7;">Tim kami siap bantu jawab semua pertanyaan kamu seputar pendaftaran &amp; promo UNSIA.</p>
                        <a href="https://wa.me/{{ config('kontak.cs.wa') }}?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20kuliah%20di%20UNSIA" target="_blank" style="display:inline-flex;align-items:center;gap:10px;background:#25D366;color:#fff;text-decoration:none;padding:15px 35px;font-size:16px;border-radius:50px;font-weight:700;transition:opacity 0.3s;" onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                            <i class="fa-brands fa-whatsapp" style="font-size:20px;"></i> Chat WhatsApp
                        </a>
                        <p style="color:rgba(255,255,255,0.5);font-size:12px;margin-top:12px;">081 3333 1686 — Buka 24/7</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- END HUBUNGI KAMI -->

<!-- SEO SECTION -->
<section style="background:#f8f9fa;padding:40px 0;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <h2 style="font-size:22px;font-weight:700;margin-bottom:15px;text-align:center;">Kuliah Online di UNSIA — Universitas Siber Asia</h2>
                <p style="color:#555;font-size:13px;line-height:2;text-align:center;">
                    <strong>UNSIA Story</strong> adalah mitra pemasaran <strong>Universitas Siber Asia (UNSIA)</strong>, universitas online pertama di Indonesia dengan sistem <strong>Pembelajaran Jarak Jauh (PJJ)</strong>. Dapatkan <strong>potongan biaya kuliah UNSIA</strong> dengan menggunakan <strong>kode referral unsia.my.id</strong> saat mendaftar di pmb.unsia.ac.id. <strong>Promo kuliah UNSIA</strong> ini memberikan <strong>potongan biaya UNSIA</strong> sebesar Rp500.000 pada semester pertama dan cashback Rp100.000 di semester pertama. Gunakan <strong>kode referal unsia.my.id</strong> atau <strong>referral code unsia.my.id</strong> untuk mendapatkan <strong>promo UNSIA</strong> ini. UNSIA menyediakan 6 program studi S1: Sistem Informasi, Informatika, Manajemen, Akuntansi, Komunikasi, dan Teknologi Informasi. Semua program studi terakreditasi BAN-PT dan sebagian terakreditasi internasional EAHEA. Dengan <strong>kuliah online murah</strong> di <strong>kampus online terbaik</strong>, kamu bisa <strong>kuliah sambil kerja</strong> dari mana saja. Daftar sekarang di pmb.unsia.ac.id dengan <strong>kode referral UNSIA</strong>: <strong>unsia.my.id</strong>.
                </p>
            </div>
        </div>
    </div>
</section>
<!-- END SEO SECTION -->

@endsection

@section('scripts')
<script>
</script>
@endsection

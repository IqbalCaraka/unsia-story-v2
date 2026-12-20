{{-- Google Tag Manager (noscript) --}}
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PCN9L82G"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

<div class="preloaders"><img src="{{ asset('assets/images/mascot-unsiro.webp') }}" alt="Loading" width="600" height="1300" style="width:120px;height:auto;"></div>

<style>
    /* Logo navbar: tingginya WAJIB auto.

       Gambarnya membawa atribut width dan height agar tempatnya sudah
       dipesan sebelum ia selesai dimuat — tanpa itu halaman melompat saat
       logo muncul. Tetapi tema hanya menulis `.site-logo img { max-width:
       100% }`, tanpa height. Akibatnya peramban memakai lebar hasil
       pembatasan CSS (150 px) sambil tetap memaksa tinggi dari atributnya
       (167 px), dan logonya terjepit menjadi hampir bujur sangkar.

       Bootstrap menyelamatkan gambar lain lewat .img-fluid yang sudah
       memuat height:auto; logo ini dan logo footer tidak memakainya. */
    .site-logo img {
        height: auto;
    }

    /* Lebar tiga kolom navbar.

       Dulu dipatok persen — logo 12%, menu 69%, tombol 19%. Patokan itu
       tidak tahu berapa lebar yang sebenarnya dibutuhkan menu, jadi begitu
       satu menu ditambahkan, daftarnya meluber ke baris kedua.
       Sekarang logo dan tombol memakai lebar seperlunya, dan menu
       mengambil sisanya. */
    #nav-logo {
        flex: 0 0 auto;
        width: auto;
        padding-right: 14px;
    }

    #nav-menu {
        flex: 1 1 auto;
        min-width: 0;
    }

    /* #nav-menu memakai d-flex, jadi <nav> di dalamnya perlu diminta
       melebar. Tanpa ini ia selebar isinya saja, dan daftar menu tidak
       punya sisa ruang untuk dibagi rata. */
    #nav-menu > #main-menu {
        flex: 1 1 auto;
        min-width: 0;
    }

    #nav-cta {
        flex: 0 0 auto;
        width: auto;
        padding-left: 18px;
        white-space: nowrap;
    }

    /* Daftar menu: satu baris, jaraknya diatur sendiri oleh peramban.

       Dua hal sekaligus di sini.

       Pertama, nowrap. Kalau daftar ini boleh membungkus, navbar diam-diam
       menjadi dua baris saat ada menu baru dan tidak ada yang memberi tahu.

       Kedua, space-between. Jarak antarmenu tidak dipatok angka tetap,
       melainkan sisa ruang dibagi rata oleh peramban. Angka tetap selalu
       salah di salah satu ukuran layar: cukup longgar di layar lebar
       berarti terlalu sesak di layar sempit, dan sebaliknya. Dengan
       space-between, di layar lega menunya merenggang sendiri, di layar
       sempit merapat sampai batas gap di bawah — tanpa pernah meluber. */
    #main-menu > ul {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        margin: 0;
        padding: 0;
    }

    #main-menu > ul > li {
        white-space: nowrap;
        padding: 0;
    }

    #main-menu > ul > li > a {
        font-size: 15px;
    }

    /* Ruang untuk tanda panah dibuat dari padding, bukan margin.

       Margin kanan akan terbaca sebagai jarak tambahan oleh space-between,
       sehingga menu bertanda panah terlihat lebih renggang daripada menu
       biasa. Padding ikut menjadi bagian lebar menunya, jadi jaraknya
       tetap rata. */
    #navigation #main-menu > ul > li.menu-item-has-children {
        margin-right: 0;
        padding-right: 15px;
    }

    #navigation #main-menu > ul > li.menu-item-has-children::after {
        right: 0;
    }

    /* Di bawah 1400px lebar isi halaman turun dari 1320px ke 1140px —
       hampir 180px hilang sekaligus. Hurufnya ikut mengecil supaya
       kedelapan menu tetap muat satu baris. */
    @media (max-width: 1399px) {
        #nav-logo { padding-right: 10px; }
        #nav-cta { padding-left: 12px; }
        #main-menu > ul { gap: 5px; }
        #main-menu > ul > li > a { font-size: 14px; }
        #navigation #main-menu > ul > li.menu-item-has-children { padding-right: 13px; }
        /* Ditulis dengan #navigation di depan agar lebih khusus daripada
           aturan .menu-sorot di bawah. Tanpa itu, aturan yang ditulis
           belakangan menang dan perapatan ini tidak berlaku — padahal
           keduanya sama-sama !important. */
        #navigation #main-menu .menu-sorot > a {
            padding-left: 10px !important;
            padding-right: 10px !important;
        }
    }

    /* Panel dropdown mengikuti panjang tulisannya.

       Tema mematoknya 210px. "Tentang Kode Referral ASN/TNI/Polri" jauh
       lebih panjang dari itu, jadi tulisannya keluar dari kotak putihnya.
       Lebarnya kini menyesuaikan isi, dengan 210px sebagai batas bawah
       supaya panel yang isinya pendek tidak jadi sempit. */
    #navigation #main-menu > ul > li > ul {
        width: auto;
        min-width: 210px;
        left: 0;
    }

    #navigation #main-menu > ul > li > ul li a {
        white-space: nowrap;
        font-size: 15px;
        padding: 10px 24px;
    }

    /* Tombol Masuk di navbar.

       Hanya ikon, tanpa tulisan. Tulisan "Masuk" memakan sekitar 70px —
       ruang yang lebih berguna untuk menu. Judulnya tetap ada lewat title
       dan aria-label, jadi tetap terbaca pembaca layar dan muncul sebagai
       tooltip saat kursor berhenti di atasnya.

       Dibuat outline supaya tidak bersaing dengan tombol Daftar yang
       merupakan aksi utama. */
    .call_to_action .nav_masuk {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        margin-right: 8px;
        padding: 0;
        border: 1px solid #0d1b2a;
        border-radius: 8px;
        color: #0d1b2a;
        font-size: 16px;
        line-height: 1;
        text-decoration: none;
        vertical-align: middle;
        transition: background-color .2s ease, color .2s ease;
    }

    .call_to_action .nav_masuk:hover,
    .call_to_action .nav_masuk:focus {
        background-color: #0d1b2a;
        color: #f0c040;
    }

    /* Menu "Minta Dihubungi" diberi blok warna sendiri.
       Ia satu-satunya menu yang mengajak bertindak, bukan membaca, jadi ia
       perlu terpisah secara visual dari menu lain yang semuanya berupa
       informasi. Kuning UNSIA di atas biru tua, warna yang sama dengan tombol
       Daftar, supaya keduanya terbaca sebagai ajakan yang sejenis. */
    #main-menu .menu-sorot > a {
        background-color: #f0c040;
        color: #0d1b2a !important;
        border-radius: 6px;
        padding-left: 14px !important;
        padding-right: 14px !important;
        font-weight: 700;
        transition: background-color .2s ease, color .2s ease;
    }

    #main-menu .menu-sorot > a:hover,
    #main-menu .menu-sorot > a:focus {
        background-color: #0d1b2a;
        color: #f0c040 !important;
    }

    /* Di menu ponsel, daftarnya tersusun ke bawah selebar layar. Blok penuh
       akan terbaca seperti header bagian, jadi penandanya dibuat garis tebal
       di sisi kiri. */
    .mobile_menu .menu-sorot > a {
        border-left: 4px solid #f0c040;
        font-weight: 700;
        color: #0d1b2a;
    }
</style>

<div class="top_header_banner">
    <section class="logo-contact">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                    <div class="single-top-contact">
                        <i class="ti-mobile"></i>
                        <h4><a href="https://wa.me/{{ config('kontak.cs.wa') }}?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20kuliah%20di%20UNSIA" target="_blank">{{ config('kontak.cs.telepon') }}</a></h4>
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                    <div class="single-top-contact">
                        <i class="fa-solid fa-file-pdf"></i>
                        <h4><a href="{{ route('brosur') }}">Lihat Brosur</a></h4>
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                    <div class="single-top-contact">
                        <i class="ti-alarm-clock"></i>
                        <h4>Buka 24 Jam / 7 Hari</h4>
                    </div>
                </div>
                <div class="col-lg-3 col-md-3 col-sm-6 col-xs-12">
                    <div class="top_social_profile">
                        <ul>
                            <li><a href="https://www.facebook.com/unsia.my.id" target="_blank" class="top_f_facebook"><i class="fa-brands fa-facebook"></i></a></li>
                            <li><a href="https://www.instagram.com/unsia.my.id" target="_blank" class="top_f_instagram"><i class="fa-brands fa-instagram"></i></a></li>
                            <li><a href="https://www.tiktok.com/@unsia.my.id" target="_blank" class="top_f_linkedin"><i class="fa-brands fa-tiktok"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div id="navigation" class="navbar-light bg-faded site-navigation">
        <div class="container">
            <div class="row">
                <div id="nav-logo" class="align-self-center">
                    <div class="site-logo">
                        <a href="{{ route('home') }}"><img src="{{ asset('assets/images/logo-unsia-horizontal.jpg') }}" alt="UNSIA Story" width="400" height="167"></a>
                    </div>
                </div>
                <div id="nav-menu" class="d-flex">
                    <nav id="main-menu">
                        <ul>
                            <li><a href="{{ route('home') }}">Beranda</a></li>
                            <li class="menu-item-has-children"><a href="{{ route('about') }}">Tentang</a>
                                <ul>
                                    <li><a href="{{ route('about') }}">Tentang Kami</a></li>
                                    <li><a href="{{ route('referral') }}">Tentang Kode Referral</a></li>
                                    <li><a href="{{ route('referral.tubel') }}">Tentang Kode Referral ASN/TNI/Polri</a></li>
                                    <li><a href="{{ route('brosur') }}">{{ config('brosur.judul') }}</a></li>
                                    <li><a href="{{ route('kalender-akademik') }}">Kalender Akademik</a></li>
                                </ul>
                            </li>
                            <li class="menu-item-has-children"><a href="#">Program Studi</a>
                                <ul>
                                    <li><a href="{{ route('prodi', 'sistem-informasi') }}">Sistem Informasi</a></li>
                                    <li><a href="{{ route('prodi', 'informatika') }}">Informatika</a></li>
                                    <li><a href="{{ route('prodi', 'manajemen') }}">Manajemen</a></li>
                                    <li><a href="{{ route('prodi', 'akuntansi') }}">Akuntansi</a></li>
                                    <li><a href="{{ route('prodi', 'komunikasi') }}">Komunikasi</a></li>
                                    <li><a href="{{ route('prodi', 'teknologi-informasi') }}">Teknologi Informasi</a></li>
                                </ul>
                            </li>
                            {{-- Menu Bantuan Pendanaan disembunyikan bersama seluruh kontennya.
                                 Route publiknya dimatikan di routes/web.php, jadi route('bantuan')
                                 akan melempar error kalau baris ini diaktifkan lebih dulu.
                                 <li><a href="/bantuan-pendanaan">Bantuan Pendanaan</a></li> --}}
                            <li class="menu-item-has-children"><a href="#">Tools</a>
                                <ul>
                                    <li><a href="{{ route('konversi') }}">Konversi Mata Kuliah</a></li>
                                </ul>
                            </li>
                            <li class="menu-item-has-children"><a href="{{ route('blog.index') }}">Artikel</a>
                                <ul>
                                    <li><a href="{{ route('blog.index', ['kategori' => 'berita']) }}">Berita</a></li>
                                    <li><a href="{{ route('blog.index', ['kategori' => 'blog']) }}">Blog</a></li>
                                </ul>
                            </li>
                            <li><a href="{{ route('bantuan-pendidikan') }}">Bantuan Pendidikan</a></li>
                            <li><a href="{{ route('faq') }}">FAQ</a></li>
                            <li class="menu-sorot"><a href="{{ route('minta-dihubungi') }}">Minta Dihubungi</a></li>
                        </ul>
                    </nav>
                </div>
                <div id="nav-cta" class="d-none d-xl-block text-end align-self-center">
                    <div class="call_to_action">
                        @guest
                            <a class="nav_masuk" href="{{ route('login') }}" title="Masuk" aria-label="Masuk">
                                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                            </a>
                        @else
                            @php($tujuanAkun = auth()->user()->isPengelola() ? 'Dashboard' : 'Akun Saya')
                            <a class="nav_masuk"
                               href="{{ auth()->user()->isPengelola() ? route('admin.dashboard') : route('profil.edit') }}"
                               title="{{ $tujuanAkun }}" aria-label="{{ $tujuanAkun }}">
                                <i class="fa-solid fa-user-circle" aria-hidden="true"></i>
                            </a>
                        @endguest
                        <a class="btn_two" href="https://pmb.unsia.ac.id" target="_blank">Daftar <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
                <ul class="mobile_menu">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('about') }}">Tentang</a>
                        <ul class="sub-menu">
                            <li><a href="{{ route('about') }}">Tentang Kami</a></li>
                            <li><a href="{{ route('referral') }}">Tentang Kode Referral</a></li>
                            <li><a href="{{ route('referral.tubel') }}">Tentang Kode Referral ASN/TNI/Polri</a></li>
                            <li><a href="{{ route('brosur') }}">{{ config('brosur.judul') }}</a></li>
                            <li><a href="{{ route('kalender-akademik') }}">Kalender Akademik</a></li>
                        </ul>
                    </li>
                    <li><a href="#">Program Studi</a>
                        <ul class="sub-menu">
                            <li><a href="{{ route('prodi', 'sistem-informasi') }}">Sistem Informasi</a></li>
                            <li><a href="{{ route('prodi', 'informatika') }}">Informatika</a></li>
                            <li><a href="{{ route('prodi', 'manajemen') }}">Manajemen</a></li>
                            <li><a href="{{ route('prodi', 'akuntansi') }}">Akuntansi</a></li>
                            <li><a href="{{ route('prodi', 'komunikasi') }}">Komunikasi</a></li>
                            <li><a href="{{ route('prodi', 'teknologi-informasi') }}">Teknologi Informasi</a></li>
                        </ul>
                    </li>
                    {{-- Bantuan Pendanaan disembunyikan, lihat catatan di menu desktop di atas. --}}
                    <li><a href="#">Tools</a>
                        <ul class="sub-menu">
                            <li><a href="{{ route('konversi') }}">Konversi Mata Kuliah</a></li>
                        </ul>
                    </li>
                    <li><a href="{{ route('blog.index') }}">Artikel</a>
                        <ul class="sub-menu">
                            <li><a href="{{ route('blog.index', ['kategori' => 'berita']) }}">Berita</a></li>
                            <li><a href="{{ route('blog.index', ['kategori' => 'blog']) }}">Blog</a></li>
                        </ul>
                    </li>
                    <li><a href="{{ route('bantuan-pendidikan') }}">Bantuan Pendidikan</a></li>
                    <li><a href="{{ route('faq') }}">FAQ</a></li>
                    <li class="menu-sorot"><a href="{{ route('minta-dihubungi') }}">Minta Dihubungi</a></li>
                    @guest
                        <li><a href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket"></i> Masuk</a></li>
                    @else
                        <li>
                            <a href="{{ auth()->user()->isPengelola() ? route('admin.dashboard') : route('profil.edit') }}">
                                <i class="fa-solid fa-user-circle"></i>
                                {{ auth()->user()->isPengelola() ? 'Dashboard' : 'Akun Saya' }}
                            </a>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </div>

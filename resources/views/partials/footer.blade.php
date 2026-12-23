<style>
    /* Baris penutup footer. Sengaja kelas sendiri, bukan .footer_copyright /
       .footer_menu bawaan tema, yang mengambang di kolom separuh lebar. */
    .footer_bawah { text-align: center; }

    .footer_bawah__hak {
        margin: 0 0 12px;
        line-height: 1.9;
        /* Tema memberi text-transform: capitalize pada hak cipta, yang mengubah
           "oleh" jadi "Oleh". Di sini biarkan apa adanya. */
        text-transform: none;
    }

    /* Peran ditahan agar tidak patah di tengah tanda kurung; kalau layarnya
       sempit, ia turun utuh ke baris berikutnya. */
    .footer_bawah__peran { display: inline-block; }

    .footer_bawah__tautan {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px 26px;
    }

    .footer_bawah__tautan a { transition: 0.3s; }
    .footer_bawah__tautan a:hover { color: #2c7aff; text-decoration: underline; }
</style>

<div class="footer section-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_footer">
                    {{-- height:auto wajib ditulis. Atribut width dan height memesan
                         tempat gambar sebelum ia dimuat, tapi tanpa height:auto
                         peramban memakai lebar hasil pembatasan CSS sambil tetap
                         memaksa tinggi dari atributnya — dan logonya terjepit. --}}
                    <a href="{{ route('home') }}"><img src="{{ asset('assets/images/logo-unsia-story.png') }}" alt="UNSIA Story" width="400" height="400" loading="lazy" style="max-width:100px;height:auto;"></a>
                    <p>UNSIA Story adalah media pemasaran digital yang merupakan bagian dari Marketing Representative Universitas Siber Asia.</p>
                </div>
                <div class="foot_social">
                    <ul>
                        <li><a href="https://www.facebook.com/unsia.my.id" target="_blank" class="top_f_facebook"><i class="fa-brands fa-facebook"></i></a></li>
                        <li><a href="https://www.instagram.com/unsia.my.id" target="_blank" class="top_f_instagram"><i class="fa-brands fa-instagram"></i></a></li>
                        <li><a href="https://www.tiktok.com/@unsia.my.id" target="_blank" class="top_f_linkedin"><i class="fa-brands fa-tiktok"></i></a></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-2 col-sm-6 col-xs-12">
                <div class="single_footer">
                    <h4>Program Studi</h4>
                    <ul>
                        <li><a href="{{ route('prodi', 'sistem-informasi') }}">Sistem Informasi</a></li>
                        <li><a href="{{ route('prodi', 'informatika') }}">Informatika</a></li>
                        <li><a href="{{ route('prodi', 'manajemen') }}">Manajemen</a></li>
                        <li><a href="{{ route('prodi', 'akuntansi') }}">Akuntansi</a></li>
                        <li><a href="{{ route('prodi', 'komunikasi') }}">Komunikasi</a></li>
                        <li><a href="{{ route('prodi', 'teknologi-informasi') }}">Teknologi Informasi</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-2 col-sm-6 col-xs-12">
                <div class="single_footer">
                    <h4>Menu</h4>
                    <ul>
                        <li><a href="{{ route('about') }}">Tentang Kami</a></li>
                        <li><a href="{{ route('referral') }}">Tentang Kode Referral</a></li>
                        {{-- Bantuan Pendanaan disembunyikan bersama seluruh kontennya.
                             Lihat catatan di routes/web.php. --}}
                        <li><a href="{{ route('konversi') }}">Konversi Mata Kuliah</a></li>
                        <li><a href="{{ route('faq') }}">FAQ</a></li>
                        <li><a href="{{ route('minta-dihubungi') }}">Minta Dihubungi</a></li>
                        {{-- Kebijakan privasi ditautkan dari setiap halaman, lewat footer.
                             Kebijakan yang hanya bisa dicapai kalau alamatnya sudah diketahui
                             sama saja dengan tidak ada — dan itu termasuk hal pertama yang
                             diperiksa saat situs ini didaftarkan sebagai mitra periklanan. --}}
                        <li><a href="{{ route('kebijakan-privasi') }}">Kebijakan Privasi</a></li>
                        <li><a href="https://pmb.unsia.ac.id" target="_blank">Daftar PMB</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6 col-xs-12">
                <div class="single_footer">
                    <h4>Hubungi Kami</h4>
                    <div class="sf_contact"><span class="ti-mobile"></span><h3>WhatsApp</h3><p><a href="https://wa.me/{{ config('kontak.cs.wa') }}" style="color:inherit;">{{ config('kontak.cs.telepon') }}</a></p></div>
                    <div class="sf_contact"><span class="ti-email"></span><h3>Website Resmi</h3><p><a href="https://unsia.ac.id" target="_blank" style="color:inherit;">unsia.ac.id</a></p></div>
                    <div class="sf_contact"><span class="ti-map"></span><h3>Pendaftaran</h3><p><a href="https://pmb.unsia.ac.id" target="_blank" style="color:inherit;">pmb.unsia.ac.id</a></p></div>
                </div>
            </div>
            <div class="col-lg-2 col-sm-6 col-xs-12">
                <div class="single_footer">
                    <h4>Kode Referral</h4>
                    <p>Masukkan kode <strong style="color:#f0c040;font-size:18px;">unsia.my.id</strong> saat mengisi biodata di pmb.unsia.ac.id</p>
                    {{-- Angkanya dihitung dari config/referral.php, tidak ditulis lepas.
                         Sebelumnya tertulis tetap "Potongan UKT Rp600.000", dan itu salah
                         dua kali: Rp600.000 adalah TOTAL keuntungan — potongan UKT
                         Rp500.000 dari UNSIA ditambah cashback Rp100.000 dari UNSIA Story —
                         sementara disclaimer dua baris di bawahnya, yang membaca config,
                         menulis "potongan biaya UKT 500 ribu". Dua angka berbeda untuk hal
                         yang sama, di footer yang sama. --}}
                    <p style="font-size:13px;margin-top:8px;">
                        Total keuntungan
                        <strong style="color:#f0c040;">{{ \App\Support\Referral::rupiah(\App\Support\Referral::totalManfaat()) }}</strong>
                        <span style="display:block;font-size:11px;color:#999;">
                            Potongan UKT {{ \App\Support\Referral::ribu(\App\Support\Referral::potongan()) }}
                            + cashback {{ \App\Support\Referral::ribu(\App\Support\Referral::cashback()) }}
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <div class="row" style="margin-top:20px;">
            <div class="col-12">
                <div style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:15px 20px;">
                    <p style="font-size:12px;color:#999;margin:0;line-height:1.8;"><strong>Disclaimer:</strong> Situs web ini (unsia.my.id) dikelola secara independen oleh {{ config('kontak.bisnis.nama') }} sebagai mitra pemasaran Universitas Siber Asia. Situs ini <strong>bukan</strong> situs resmi universitas. Situs web utama universitas dapat diakses di <a href="https://unsia.ac.id" target="_blank" style="color:#f0c040;">unsia.ac.id</a>. Seluruh proses pendaftaran mahasiswa baru dilakukan melalui portal resmi <a href="https://pmb.unsia.ac.id" target="_blank" style="color:#f0c040;">pmb.unsia.ac.id</a>. Kode referral yang kami sediakan memberikan potongan biaya UKT {{ \App\Support\Referral::ribu(\App\Support\Referral::potongan()) }} dari UNSIA dan cashback {{ \App\Support\Referral::ribu(\App\Support\Referral::cashback()) }} dari UNSIA Story bagi calon mahasiswa yang mendaftar melalui portal resmi universitas.</p>
                </div>
            </div>
        </div>

        {{-- Baris penutup footer.

             Tidak memakai .footer_copyright dan .footer_menu dari tema, karena
             keduanya mengambang (float) di kolom separuh lebar sementara teks di
             dalamnya dipusatkan — begitu teks hak ciptanya memanjang, kalimatnya
             patah di tengah dan baris keduanya tampak nyelip. Di sini keduanya
             ditumpuk dalam satu kolom penuh dan dipusatkan. --}}
        <div class="row fc">
            <div class="col-12">
                <div class="footer_bawah">
                    {{-- Nama diambil dari config/kontak.php, sama dengan yang tampil di
                         blok Kontak Bisnis halaman Tentang, supaya tidak bisa berbeda.
                         Tahunnya tetap dihitung date('Y') agar tidak usang tiap Januari. --}}
                    <p class="footer_bawah__hak" data-footer-hak>
                        &copy; {{ date('Y') }} UNSIA Story oleh {{ config('kontak.bisnis.nama') }}
                        <span class="footer_bawah__peran">(Mitra Pemasaran <a href="https://unsia.ac.id" class="text-dark" target="_blank">Universitas Siber Asia</a>)</span>
                    </p>

                    <ul class="footer_bawah__tautan">
                        <li><a href="https://unsia.ac.id" target="_blank">unsia.ac.id</a></li>
                        <li><a href="https://pmb.unsia.ac.id" target="_blank">pmb.unsia.ac.id</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Aset::v() menempelkan penanda versi dari waktu ubah berkasnya — lihat
     keterangan di layouts/app.blade.php. Tautan JS baru harus memakainya juga. --}}
<script src="{{ \App\Support\Aset::v('assets/js/jquery-1.12.4.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/owlcarousel/js/owl.carousel.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/jquery-simple-mobilemenu.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/jquery.magnific-popup.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/jquery.mixitup.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/gsap.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/ScrollTrigger.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/scrolltopcontrol.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/jquery.inview.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/wow.min.js') }}"></script>
<script src="{{ \App\Support\Aset::v('assets/js/scripts.js') }}"></script>

{{-- Pencatatan klik WhatsApp untuk konversi Google Ads.

     Judulnya dulu menyebut brosur juga, padahal kodenya hanya memeriksa wa.me —
     unduhan brosur tidak pernah tercatat sekali pun. Sekarang tombol brosur
     menuju halaman tersendiri, jadi minatnya terbaca dari kunjungan halaman itu
     dan tidak perlu dicatat dari sini. --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.addEventListener('click', function(e) {
    var link = e.target.closest('a');
    if (link && link.href && link.href.indexOf('wa.me') !== -1) {
      if (typeof gtag === 'function') {
        gtag('event', 'manual_event_CONTACT', { event_category: 'WhatsApp', event_label: link.href });
      }
    }
  });
});
</script>

{{-- =====================================================================
     TOMBOL MELAYANG

     Dulu kedua tombol ini dipatok di tepi kanan pada ketinggian TENGAH layar
     (top:50%). Di ponsel itu dua lingkaran yang menutupi teks di bagian paling
     terbaca dari layar, sekaligus di tempat yang paling sulit dijangkau jempol.
     Sekarang keduanya di sudut kanan bawah.

     env(safe-area-inset-bottom) menjaganya tetap di atas bilah gestur iPhone.
     Peramban yang tidak mengenal env() memakai 0px dari nilai cadangannya,
     jadi tidak ada yang rusak.

     Gayanya ditulis sebagai CSS, bukan atribut style, supaya ukurannya bisa
     mengecil di layar sempit — hal yang tidak bisa dilakukan style sebaris.
     ===================================================================== --}}
<style>
.aksi_melayang {
    position: fixed;
    right: 20px;
    bottom: calc(20px + env(safe-area-inset-bottom, 0px));
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.aksi_melayang a {
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: #fff;
    text-decoration: none;
    transition: transform .2s;
}

.aksi_melayang a:hover,
.aksi_melayang a:focus {
    color: #fff;
    transform: scale(1.07);
}

.aksi_melayang__wa {
    background: #25D366;
    box-shadow: 0 4px 15px rgba(37, 211, 102, .4);
}

.aksi_melayang__brosur {
    background: #e53935;
    box-shadow: 0 4px 15px rgba(229, 57, 53, .4);
}

@media (max-width: 575px) {
    .aksi_melayang {
        right: 14px;
        bottom: calc(14px + env(safe-area-inset-bottom, 0px));
        gap: 10px;
    }

    .aksi_melayang a {
        width: 50px;
        height: 50px;
    }
}

/* Tombol "ke atas" dipindah ke sudut KIRI bawah.

   scrolltopcontrol.js memasang posisinya sebagai style sebaris lewat jQuery
   .css(), jadi hanya !important yang bisa menggesernya. Dipindah ke kiri, bukan
   ditumpuk di atas kedua tombol di kanan: tumpukan tiga lingkaran di sudut yang
   sama menyita seperempat tinggi layar ponsel, dan yang paling sering dituju
   justru tertutup. */
#topcontrol {
    right: auto !important;
    left: 18px !important;
    bottom: calc(18px + env(safe-area-inset-bottom, 0px)) !important;
}
</style>

<div class="aksi_melayang">
    {{-- Menuju halaman baca brosur, bukan mengunduh langsung. Di ponsel,
         unduhan langsung berarti pengunjung meninggalkan situs ini untuk
         membuka berkasnya di aplikasi lain — dan sebagian besar tidak
         kembali. --}}
    <a href="{{ route('brosur') }}" class="aksi_melayang__brosur"
       title="Lihat Brosur UNSIA" aria-label="Lihat Brosur UNSIA">
        <i class="fa-solid fa-file-pdf" style="font-size: 24px;" aria-hidden="true"></i>
    </a>

    <a href="https://wa.me/{{ config('kontak.cs.wa') }}?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20kuliah%20di%20UNSIA"
       target="_blank" rel="noopener" class="aksi_melayang__wa"
       title="Tanya via WhatsApp" aria-label="Tanya via WhatsApp">
        <i class="fa-brands fa-whatsapp" style="font-size: 28px;" aria-hidden="true"></i>
    </a>
</div>

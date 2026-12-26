@extends('layouts.app')

@section('title', 'Tentang Kode Referral unsia.my.id - Potongan UKT & Cashback | UNSIA Story')
@section('description', 'Keuntungan kode referral unsia.my.id untuk tahun ajar genap 2026/2027: total Rp600.000 — potongan UKT Rp500.000 dari UNSIA dan cashback Rp100.000 dari UNSIA Story, plus pendampingan grup dan webinar gratis. Berlaku untuk jalur Reguler maupun Alih Jenjang dan Transfer.')
@section('keywords', 'kode referral unsia, potongan ukt unsia, cashback unsia, referral unsia.my.id, diskon kuliah unsia, pendampingan kuliah unsia, jalur reguler unsia, alih jenjang unsia, transfer kuliah unsia')

@section('hero')
    @include('partials.page-hero', [
        'title' => 'Tentang Kode Referral',
        'crumbs' => ['Tentang' => route('about'), 'Kode Referral' => null],
    ])
@endsection

@section('content')

<!-- APA ITU KODE REFERRAL -->
<section class="section-padding">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <h4 style="color:#2c7aff;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Apa Itu Kode Referral?</h4>
                <h2 style="font-weight:700;font-size:32px;margin-bottom:20px;">Satu Kode, Lima Keuntungan</h2>
                <p style="color:#555;font-size:16px;line-height:1.8;margin-bottom:15px;">Kode referral <strong style="color:#2c7aff;">unsia.my.id</strong> adalah kode yang kamu masukkan saat mengisi biodata pendaftaran di <a href="https://pmb.unsia.ac.id" target="_blank" style="color:#2c7aff;font-weight:600;">pmb.unsia.ac.id</a>. Kode ini menandakan bahwa kamu mendaftar melalui kami sebagai mitra pemasaran Universitas Siber Asia.</p>
                <p style="color:#555;font-size:16px;line-height:1.8;margin-bottom:15px;">Memakai kode ini <strong>tidak menambah biaya apa pun</strong>. Proses pendaftaran, seleksi, dan status kemahasiswaanmu sama persis dengan pendaftar lain — bedanya kamu mendapat potongan biaya dari universitas, plus pendampingan dari kami.</p>

                {{-- Cakupan jalurnya ditulis tersurat.

                     Halaman ini tidak pernah menyebut jalur sama sekali,
                     sementara halaman unsia.tubel dengan tegas menolak jalur
                     Reguler. Orang yang membaca keduanya wajar menyimpulkan
                     kode di sini juga punya batasan yang tidak disebutkan, lalu
                     ragu memakainya. Kode umum memang tidak punya batasan itu,
                     dan itu harus dikatakan, bukan dibiarkan tersirat.

                     Nama jalurnya mengikuti penulisan resmi portal PMB, sama
                     dengan config/pendaftaran.php: "Alih Jenjang dan Transfer"
                     adalah satu jalur, bukan dua. --}}
                <div style="background:#e8f5e9;padding:15px 20px;border-radius:8px;border-left:4px solid #2e7d32;margin-bottom:15px;">
                    <p style="margin:0 0 8px;color:#555;font-size:14px;line-height:1.8;">
                        <i class="fa-solid fa-circle-check" style="color:#2e7d32;margin-right:6px;"></i>
                        <strong>Berlaku untuk semua jalur pendaftaran</strong> &mdash; <strong>Reguler</strong> maupun
                        <strong>Alih Jenjang dan Transfer</strong>. Baik kamu mendaftar dari ijazah SMA/SMK sederajat
                        maupun melanjutkan dari D3 atau pindahan dari kampus lain, keuntungannya sama persis.
                    </p>
                    <p style="margin:0;color:#777;font-size:13px;line-height:1.8;">
                        Khusus <strong>ASN, TNI, dan Polri</strong> yang masuk lewat Alih Jenjang dan Transfer, ada kode
                        tersendiri dengan pendampingan pemetaan SKS dan pengurusan izin belajar &mdash;
                        <a href="{{ route('referral.tubel') }}" style="color:#2c7aff;font-weight:600;">lihat kode unsia.tubel</a>.
                    </p>
                </div>

                <div style="background:#e3f2fd;padding:15px 20px;border-radius:8px;border-left:4px solid #2c7aff;">
                    <p style="margin:0;color:#555;font-size:14px;line-height:1.8;"><i class="fa-solid fa-triangle-exclamation" style="color:#e65100;margin-right:6px;"></i> <strong>Penting:</strong> kolom kode referral hanya muncul <strong>{{ \App\Support\Referral::waktuIsi() }}</strong>. Lewat dari tahap itu, kodenya tidak bisa dimasukkan lagi dan potongannya tidak bisa diproses mundur.</p>
                </div>
            </div>
            <div class="col-lg-5 col-md-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s">
                <div style="background:linear-gradient(135deg,#0d1b2a,#1a2d4a);border-radius:16px;padding:40px 30px;margin-top:30px;">
                    <p style="color:rgba(255,255,255,0.6);font-size:13px;text-transform:uppercase;letter-spacing:2px;margin-bottom:10px;">Kode Referral</p>
                    <h2 style="color:#f0c040;font-size:30px;font-weight:700;margin-bottom:15px;letter-spacing:1px;">unsia.my.id</h2>
                    <p style="color:rgba(255,255,255,0.75);font-size:14px;margin:0 0 6px;">Ketik persis seperti di atas pada kolom referral</p>
                    <p style="color:rgba(255,255,255,0.55);font-size:13px;line-height:1.6;margin:0;">Berlaku di jalur Reguler<br>maupun Alih Jenjang dan Transfer</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- KEUNTUNGAN -->
<section class="section-padding" style="background:#f8f9fa;">
    <div class="container">
        <div class="section-title text-center">
            <h4>Keuntungan</h4>
            <h2>Apa yang Kamu Dapat?</h2>
        </div>
        <div class="row">
            @php
                $keuntungan = [
                    // Ditaruh paling atas atas permintaan pemilik: ini manfaat
                    // yang paling membedakan, dan yang paling diingat orang.
                    //
                    // Besaran dan kuotanya sengaja TIDAK disebut, sejalan dengan
                    // FAQ program. Yang dijanjikan di sini hanya kesempatan
                    // mengikuti seleksinya, bukan hasilnya.
                    [
                        'icon' => 'fa-graduation-cap',
                        'color' => '#f0a000',
                        'judul' => 'Bantuan Pendidikan — UNSIA Story Support',
                        'teks' => 'Berkesempatan mengikuti <strong>seleksi Bantuan Pendidikan</strong> dari UNSIA Story — bantuan biaya kuliah yang diseleksi berdasarkan prestasi akademik. Hanya untuk pendaftar yang memakai kode referral kami. <em>Syarat dan ketentuan berlaku.</em>',
                    ],
                    [
                        'icon' => 'fa-tags',
                        'color' => '#2c7aff',
                        'judul' => 'Potongan UKT Rp500.000',
                        'teks' => 'Potongan langsung <strong>dari UNSIA</strong> di <strong>semester pertama</strong>. UKT yang semula Rp3.000.000 menjadi <strong>Rp2.500.000</strong>.',
                    ],
                    [
                        'icon' => 'fa-hand-holding-dollar',
                        'color' => '#2e7d32',
                        'judul' => 'Cashback Rp100.000',
                        'teks' => 'Dana kembali <strong>dari UNSIA Story</strong>, juga di <strong>semester pertama</strong>. Digabung dengan potongan di atas, total keuntungan tunai yang kamu terima <strong>Rp600.000</strong>.',
                    ],
                    [
                        'icon' => 'fa-user-group',
                        'color' => '#e65100',
                        'judul' => 'Pendampingan Grup',
                        'teks' => 'Di <strong>awal masa kuliah</strong>, kamu dimasukkan ke grup pendampingan bersama mahasiswa lain yang mendaftar lewat kami. Bingung soal LMS, jadwal, atau cara bayar cicilan? Tinggal tanya di grup.',
                    ],
                    [
                        'icon' => 'fa-video',
                        'color' => '#7b1fa2',
                        'judul' => 'Webinar Gratis',
                        'teks' => 'Ikut kegiatan webinar yang kami adakan <strong>tanpa biaya</strong> — mulai dari tips belajar daring, pengembangan karier, sampai bahasan seputar perkuliahan di UNSIA.',
                    ],
                    // Kartu "Peluang Bantuan Biaya Pendidikan" disembunyikan bersama
                    // seluruh konten Bantuan Pendanaan. Lihat catatan di routes/web.php.
                    // Saat dipulihkan, ganti juga judul bagian di atas kembali menjadi
                    // "Lima Keuntungan" dan tautkan lagi ke route('bantuan').
                ];
            @endphp
            @foreach ($keuntungan as $i => $item)
                <div class="col-lg-6 col-md-6 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.{{ $i + 1 }}s" style="margin-bottom:25px;">
                    <div style="background:#fff;padding:30px;border-radius:12px;box-shadow:0 5px 20px rgba(0,0,0,0.06);height:100%;display:flex;gap:18px;align-items:flex-start;">
                        <div style="background:{{ $item['color'] }}1a;width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fa-solid {{ $item['icon'] }}" style="font-size:22px;color:{{ $item['color'] }};"></i>
                        </div>
                        <div>
                            <h4 style="font-weight:700;margin-bottom:8px;font-size:19px;">{{ $item['judul'] }}</h4>
                            <p style="color:#555;margin:0;line-height:1.8;">{!! $item['teks'] !!}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- RINCIAN BIAYA -->
<section class="section-padding" style="background:linear-gradient(135deg,#0d1b2a,#1a2d4a);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <h4 style="color:#f0c040;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Rincian Biaya</h4>
                <h2 style="color:#fff;font-size:32px;font-weight:700;margin-bottom:15px;">Berapa yang Benar-Benar Kamu Bayar?</h2>
                <p style="color:rgba(255,255,255,0.75);font-size:16px;line-height:1.8;margin-bottom:20px;">UKT Universitas Siber Asia adalah <strong style="color:#fff;">Rp3.000.000 per semester</strong> dan bisa dicicil hingga tiga kali. Dengan kode referral untuk <strong style="color:#fff;">tahun ajar genap 2026/2027</strong>, semester pertamamu jadi seperti ini &mdash; kedua keuntungan tunai turun di semester 1:</p>
                <ul style="list-style:none;padding:0;color:rgba(255,255,255,0.8);font-size:15px;line-height:2.2;">
                    <li><i class="fa-solid fa-check-circle" style="color:#f0c040;margin-right:10px;"></i> UKT normal: <strong style="color:#fff;">Rp3.000.000</strong></li>
                    <li><i class="fa-solid fa-check-circle" style="color:#f0c040;margin-right:10px;"></i> Potongan UKT dari UNSIA: <strong style="color:#f0c040;">&minus; Rp500.000</strong> → bayar <strong style="color:#fff;font-size:18px;">Rp2.500.000</strong></li>
                    <li><i class="fa-solid fa-check-circle" style="color:#f0c040;margin-right:10px;"></i> Cashback dari UNSIA Story: <strong style="color:#f0c040;">&minus; Rp100.000</strong> → biaya bersih <strong style="color:#fff;font-size:18px;">Rp2.400.000</strong></li>
                    <li><i class="fa-solid fa-check-circle" style="color:#f0c040;margin-right:10px;"></i> Semester selanjutnya: <strong style="color:#fff;">Rp3.000.000</strong> (bisa dicicil 3x)</li>
                    <li><i class="fa-solid fa-check-circle" style="color:#f0c040;margin-right:10px;"></i> Kesempatan lulus dalam <strong style="color:#fff;">3,5 tahun</strong></li>
                </ul>
            </div>
            <div class="col-lg-5 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s">
                <div style="background:rgba(255,255,255,0.08);border:2px solid rgba(255,255,255,0.15);border-radius:16px;padding:35px 30px;margin-top:20px;text-align:center;">
                    <p style="color:rgba(255,255,255,0.6);font-size:13px;text-transform:uppercase;letter-spacing:2px;margin-bottom:8px;">Total Keuntungan Tunai</p>
                    <h2 style="color:#f0c040;font-size:42px;font-weight:700;margin-bottom:8px;">Rp600.000</h2>
                    <p style="color:rgba(255,255,255,0.7);font-size:14px;margin-bottom:25px;">
                        Rp500.000 potongan UKT dari UNSIA<br>
                        + Rp100.000 cashback dari UNSIA Story
                    </p>
                    <a href="https://pmb.unsia.ac.id" target="_blank" class="btn_two" style="display:inline-block;">Daftar Sekarang <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CARA PAKAI -->
<section class="section-padding">
    <div class="container">
        <div class="section-title text-center">
            <h4>Cara Pakai</h4>
            <h2>Empat Langkah Saja</h2>
        </div>
        <div class="row">
            @php
                $langkah = [
                    ['judul' => 'Buka Portal PMB', 'teks' => 'Masuk ke <strong>pmb.unsia.ac.id</strong>, lalu pilih jalur sesuai kondisimu — <strong>Reguler</strong> atau <strong>Alih Jenjang dan Transfer</strong>. Kode ini berlaku di keduanya.'],
                    ['judul' => 'Isi Biodata', 'teks' => 'Lengkapi data diri sampai ke bagian yang meminta kode referral.'],
                    ['judul' => 'Ketik Kodenya', 'teks' => 'Masukkan <strong>unsia.my.id</strong> pada kolom referral &mdash; '.\App\Support\Referral::waktuIsi().'.'],
                    ['judul' => 'Kabari Kami', 'teks' => 'Hubungi kami lewat WhatsApp agar pendampingan dan akses webinar bisa segera dibuka.'],
                ];
            @endphp
            @foreach ($langkah as $i => $item)
                <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.{{ $i + 1 }}s" style="margin-bottom:25px;">
                    <div style="background:#fff;padding:28px 24px;border-radius:12px;box-shadow:0 5px 20px rgba(0,0,0,0.06);height:100%;text-align:center;">
                        <div style="background:#f0c040;color:#0d1b2a;width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:18px;margin:0 auto 15px;">{{ $i + 1 }}</div>
                        <h5 style="font-weight:700;margin-bottom:8px;">{{ $item['judul'] }}</h5>
                        <p style="color:#555;margin:0;font-size:15px;line-height:1.8;">{!! $item['teks'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- CTA -->
<section class="section-padding" style="background:#f8f9fa;padding-top:0;">
    <div class="container">
        <div class="row">
            <div class="col-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <div style="background:#fff;border-radius:16px;padding:40px 30px;text-align:center;box-shadow:0 5px 20px rgba(0,0,0,0.06);">
                    <h3 style="font-weight:700;margin-bottom:10px;">Masih Ada yang Ingin Ditanyakan?</h3>
                    <p style="color:#555;font-size:16px;margin-bottom:25px;">Tanya langsung ke {{ config('kontak.cs.nama') }}, customer service kami, di {{ config('kontak.cs.telepon') }}.</p>
                    <a href="https://wa.me/{{ config('kontak.cs.wa') }}?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20kode%20referral%20unsia.my.id" target="_blank" class="btn_two" style="display:inline-block;margin-right:10px;">
                        <i class="fa-brands fa-whatsapp"></i> Tanya via WhatsApp
                    </a>
                    <a href="{{ route('faq') }}" class="btn_two" style="display:inline-block;background:transparent;border:1px solid #0d1b2a;color:#0d1b2a;">Lihat FAQ</a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@extends('layouts.app')

@section('title', 'Kode Referral unsia.tubel — Alih Jenjang & Transfer ASN, TNI, Polri | UNSIA Story')
@section('description', 'Kode referral unsia.tubel untuk ASN, TNI, dan Polri yang melanjutkan ke S1 Universitas Siber Asia lewat jalur Alih Jenjang dan Transfer — bukan jalur Reguler. Berlaku untuk tugas belajar maupun izin belajar, dengan pendampingan pemetaan SKS dan pengurusan perizinan.')
@section('keywords', 'kode referral unsia tubel, alih jenjang asn, transfer kuliah asn, kuliah asn, kuliah tni polri, tugas belajar asn, izin belajar asn, kuliah online asn, d3 ke s1 asn, penyesuaian ijazah')

@section('hero')
    @include('partials.page-hero', [
        'title' => 'Kode Referral unsia.tubel',
        'crumbs' => ['Tentang' => route('about'), 'Kode Referral ASN/TNI/Polri' => null],
    ])
@endsection

@section('content')

<!-- PEMBUKA -->
<section class="section-padding">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                {{-- Dulu "Jalur Aparatur Negara". Diganti karena di halaman ini
                     kata "jalur" sudah dipakai untuk nama jalur resmi PMB, dan
                     jalur bernama "Aparatur Negara" tidak ada di portal. --}}
                <h4 style="color:#0d47a1;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Untuk Aparatur Negara</h4>
                <h2 style="font-weight:700;font-size:32px;margin-bottom:20px;">Sudah Lama Mengabdi, Ijazahnya Masih Tertunda</h2>
                <p style="color:#555;font-size:16px;line-height:1.8;margin-bottom:15px;">Banyak ASN, anggota TNI, dan Polri menunda kuliah bukan karena tidak mau, melainkan karena jadwal dinas tidak pernah memberi ruang. Padahal ijazah S1 sering jadi syarat kenaikan pangkat dan penyesuaian ijazah.</p>
                <p style="color:#555;font-size:16px;line-height:1.8;margin-bottom:15px;">Universitas Siber Asia menyelenggarakan kuliah <strong>100% daring</strong>, sehingga bisa diikuti tanpa meninggalkan tugas. Untuk aparatur negara yang <strong>melanjutkan dari D3</strong> atau <strong>pindah dari kampus lain</strong>, kami menyediakan kode referral tersendiri beserta pendampingan yang memang dibutuhkan di lingkungan kepegawaian.</p>

                {{-- Batas kelayakan, bukan keterangan tambahan.

                     Kode ini hanya berlaku di jalur Alih Jenjang dan Transfer.
                     Seorang ASN lulusan SMA yang memakainya di jalur Reguler
                     baru mengetahui kodenya tidak terpakai SETELAH membayar
                     UKT — dan kode tidak bisa diproses mundur (lihat peringatan
                     merah di bagian Cara Memakainya). Karena itu syaratnya
                     ditaruh di layar pertama, sebelum ketujuh manfaatnya,
                     bukan di catatan kaki.

                     Nama jalurnya mengikuti penulisan resmi di portal PMB:
                     "Alih Jenjang dan Transfer" adalah SATU jalur, bukan dua. --}}
                <div style="background:#e3f2fd;border-radius:10px;padding:15px 20px;margin-top:20px;border-left:4px solid #0d47a1;">
                    <p style="margin:0;color:#555;font-size:14px;line-height:1.8;">
                        <i class="fa-solid fa-user-check" style="color:#0d47a1;margin-right:6px;"></i>
                        Kode ini khusus jalur <strong>Alih Jenjang dan Transfer</strong> bagi ASN, TNI, dan Polri &mdash;
                        <strong>bukan jalur Reguler</strong>. Kalau Anda mendaftar dari ijazah SMA/SMK sederajat,
                        gunakan kode umum
                        <a href="{{ route('referral') }}" style="color:#2c7aff;font-weight:600;">{{ \App\Support\Referral::kode() }}</a>.
                    </p>
                </div>

                <div style="background:#fff3e0;border-radius:10px;padding:15px 20px;margin-top:15px;border-left:4px solid #ff9800;">
                    <p style="margin:0;color:#555;font-size:14px;line-height:1.8;">
                        <i class="fa-solid fa-circle-info" style="color:#e65100;margin-right:6px;"></i>
                        Kode ini berlaku untuk <strong>tugas belajar</strong> maupun <strong>izin belajar</strong>. Memakainya <strong>tidak mengubah status kepegawaian</strong> Anda &mdash; pengurusan izin tetap melalui instansi masing-masing.
                    </p>
                </div>
            </div>

            <div class="col-lg-5 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s">
                <div style="background:linear-gradient(135deg,#1565c0,#0d47a1);border-radius:16px;padding:40px 30px;text-align:center;">
                    <p style="color:rgba(255,255,255,0.6);font-size:13px;text-transform:uppercase;letter-spacing:2px;margin-bottom:10px;">Kode Referral</p>
                    <p style="color:#f0c040;font-size:34px;font-weight:800;letter-spacing:2px;margin-bottom:12px;word-break:break-all;">unsia.tubel</p>
                    <p style="color:rgba(255,255,255,0.85);font-size:15px;margin:0 0 6px;">Khusus ASN, TNI, dan Polri</p>
                    <p style="color:rgba(255,255,255,0.65);font-size:13px;line-height:1.6;margin:0;">Jalur Alih Jenjang dan Transfer<br>&mdash; bukan jalur Reguler</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LIMA MANFAAT -->
<section class="section-padding" style="background:#f8f9fa;">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" style="margin-bottom:40px;">
                <h4 style="color:#0d47a1;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Yang Anda Dapatkan</h4>
                <h2 style="font-weight:700;font-size:32px;">Tujuh Manfaat untuk Aparatur</h2>
            </div>
        </div>

        <div class="row">
            @php
                // Urutannya disengaja: Bantuan Pendidikan paling atas karena itu
                // manfaat yang paling membedakan. Besaran dan kuotanya TIDAK
                // disebut di mana pun, sejalan dengan FAQ programnya — yang
                // dijanjikan hanya kesempatan mengikuti seleksinya.
                $manfaat = [
                    [
                        'icon' => 'fa-graduation-cap',
                        'color' => '#f0a000',
                        'judul' => 'Bantuan Pendidikan — UNSIA Story Support',
                        'teks' => 'Berkesempatan mengikuti <strong>seleksi Bantuan Pendidikan</strong> dari UNSIA Story — bantuan biaya kuliah yang diseleksi berdasarkan prestasi akademik. Hanya untuk pendaftar yang memakai kode referral kami. <em>Syarat dan ketentuan berlaku.</em>',
                    ],
                    // Dua manfaat tunai, sama persis dengan halaman referral
                    // umum. Angkanya ditarik dari config/referral.php, bukan
                    // diketik ulang, supaya tidak bisa menyimpang dari halaman
                    // lain yang menyebut angka yang sama.
                    [
                        'icon' => 'fa-tags',
                        'color' => '#2c7aff',
                        'judul' => 'Potongan UKT ' . \App\Support\Referral::rupiah(\App\Support\Referral::potongan()),
                        'teks' => 'Potongan langsung <strong>dari UNSIA</strong> di <strong>semester pertama</strong>. UKT yang semula ' . \App\Support\Referral::rupiah(\App\Support\Referral::ukt()) . ' menjadi <strong>' . \App\Support\Referral::rupiah(\App\Support\Referral::setelahPotongan()) . '</strong>.',
                    ],
                    [
                        'icon' => 'fa-hand-holding-dollar',
                        'color' => '#2e7d32',
                        'judul' => 'Cashback ' . \App\Support\Referral::rupiah(\App\Support\Referral::cashback()),
                        'teks' => 'Dana kembali <strong>dari UNSIA Story</strong>, juga di <strong>semester pertama</strong>. Digabung dengan potongan di atas, total keuntungan tunai yang kamu terima <strong>' . \App\Support\Referral::rupiah(\App\Support\Referral::totalManfaat()) . '</strong>.',
                    ],
                    [
                        'icon' => 'fa-diagram-project',
                        'color' => '#0d47a1',
                        'judul' => 'Pendampingan Pemetaan SKS Mata Kuliah',
                        'teks' => 'Kami bantu memetakan mata kuliah dari transkrip Anda ke program studi S1 yang paling selaras, agar hasil konversinya optimal. <strong>Penetapan akhir tetap merupakan kewenangan kampus.</strong>',
                    ],
                    [
                        'icon' => 'fa-file-signature',
                        'color' => '#2e7d32',
                        'judul' => 'Pendampingan Administrasi Perizinan',
                        'teks' => 'Bantuan menyiapkan berkas pengurusan <strong>Tugas Belajar</strong> maupun <strong>Izin Belajar</strong>, termasuk dokumen yang biasa diminta instansi.',
                    ],
                    [
                        'icon' => 'fa-user-group',
                        'color' => '#e65100',
                        'judul' => 'Pendampingan Grup Semester 1',
                        'teks' => 'Grup pendampingan untuk melewati semester pertama — dari cara akses LMS, jadwal, sampai persiapan ujian.',
                    ],
                    [
                        'icon' => 'fa-screwdriver-wrench',
                        'color' => '#7b1fa2',
                        'judul' => 'Workshop Asah Skill',
                        'teks' => 'Sesi pelatihan keterampilan praktis di luar materi perkuliahan.',
                    ],
                ];
            @endphp

            @foreach ($manfaat as $i => $item)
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

        <div class="row">
            <div class="col-12">
                {{-- Pembayarnya dibedakan dengan tegas. Potongan UKT berasal dari
                     kampus, bukan dari kami; menyapu semuanya jadi "manfaat dari
                     UNSIA Story" akan menjadi klaim yang tidak benar. --}}
                <p style="color:#777;font-size:14px;line-height:1.8;margin-top:10px;">
                    <strong>Potongan UKT</strong> diberikan oleh Universitas Siber Asia. Enam manfaat lainnya &mdash;
                    cashback, Bantuan Pendidikan, dan keempat pendampingan &mdash; berasal dari <strong>UNSIA Story</strong>,
                    dan bukan bagian dari layanan akademik kampus.
                    Rincian manfaat tunainya juga dapat dibaca di halaman
                    <a href="{{ route('referral') }}" style="color:#2c7aff;font-weight:600;">Tentang Kode Referral</a>.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- UNTUK SIAPA -->
<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-lg-7 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <h2 style="font-weight:700;font-size:30px;margin-bottom:20px;">Untuk Siapa Kode Ini?</h2>
                {{-- Tiap butir harus menyiratkan pendidikan tinggi yang sudah
                     ditempuh. Versi sebelumnya berbunyi "ASN yang membutuhkan
                     ijazah S1" tanpa syarat apa pun, sehingga ASN lulusan SMA
                     ikut merasa halaman ini untuknya — padahal ia masuk jalur
                     Reguler dan kodenya tidak akan terpakai. --}}
                <ul style="color:#555;font-size:16px;line-height:2.2;padding-left:20px;">
                    <li><strong>ASN pemegang ijazah D3</strong> yang membutuhkan ijazah S1 untuk kenaikan pangkat atau penyesuaian ijazah</li>
                    <li><strong>Anggota TNI</strong> lulusan D3 yang ingin melanjutkan ke S1 tanpa meninggalkan satuan</li>
                    <li><strong>Anggota Polri</strong> yang sudah menempuh D3 dan membutuhkan gelar sarjana untuk jenjang kariernya</li>
                    <li><strong>Lulusan sekolah kedinasan</strong> berijazah setara D3 yang ingin alih jenjang ke S1</li>
                    <li><strong>Yang pernah kuliah S1 tapi berhenti</strong> karena penugasan atau mutasi &mdash; mata kuliahnya dibawa lewat jalur Transfer</li>
                </ul>

                <div style="background:#f5f5f5;border-radius:10px;padding:16px 20px;margin-top:10px;border-left:4px solid #9e9e9e;">
                    <p style="margin:0;color:#555;font-size:14px;line-height:1.8;">
                        <strong>Belum pernah kuliah?</strong> Aparatur yang mendaftar dari ijazah SMA/SMK sederajat masuk
                        <strong>jalur Reguler</strong>, dan jalur itu tidak memakai kode ini. Manfaat tunainya tetap sama
                        &mdash; silakan pakai kode umum
                        <a href="{{ route('referral') }}" style="color:#2c7aff;font-weight:600;">{{ \App\Support\Referral::kode() }}</a>.
                    </p>
                </div>
            </div>

            <div class="col-lg-5 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s">
                <div style="background:#f0f4ff;border-radius:14px;padding:30px;border-left:5px solid #0d47a1;">
                    <h4 style="font-weight:700;font-size:19px;margin-bottom:12px;">Punya Ijazah D3?</h4>
                    <p style="color:#555;font-size:15px;line-height:1.8;margin-bottom:18px;">Mata kuliah yang sudah ditempuh tidak perlu diulang dari awal. Cek dulu perkiraan konversinya sebelum mendaftar &mdash; gratis, tanpa perlu mendaftar.</p>
                    <a href="{{ route('konversi') }}" class="btn_two" style="display:inline-block;">Cek Konversi Mata Kuliah</a>
                    <p style="color:#777;font-size:13px;line-height:1.7;margin:15px 0 0;">Hasilnya perkiraan, bukan keputusan. Jumlah mata kuliah yang diakui ditentukan penilaian kampus atas transkrip masing-masing pendaftar.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CARA PAKAI -->
<section class="section-padding" style="background:#f8f9fa;">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" style="margin-bottom:40px;">
                <h2 style="font-weight:700;font-size:32px;">Cara Memakainya</h2>
            </div>
        </div>

        <div class="row">
            @php
                $langkah = [
                    // Langkah ini sempat menyuruh "pilih jalur sesuai kondisi
                    // Anda — Reguler, Alih Jenjang, atau Transfer", yang
                    // bertentangan dengan syarat di layar pertama. Jalurnya
                    // bukan pilihan bebas: kode ini hanya terbaca di satu jalur.
                    ['judul' => 'Daftar di Portal PMB', 'teks' => 'Buka pmb.unsia.ac.id, lalu pilih jalur <strong>Alih Jenjang dan Transfer</strong>. Jangan pilih Reguler — kode ini tidak berlaku di sana.'],
                    ['judul' => 'Isi Biodata', 'teks' => 'Lengkapi data diri sampai ke bagian yang meminta kode referral.'],
                    ['judul' => 'Ketik Kodenya', 'teks' => 'Masukkan <strong>unsia.tubel</strong> pada kolom referral &mdash; <strong>'.\App\Support\Referral::waktuIsi().'</strong>.'],
                    ['judul' => 'Kabari Kami', 'teks' => 'Hubungi kami lewat WhatsApp agar pendampingan pemetaan SKS dan pengurusan perizinan bisa segera dimulai.'],
                ];
            @endphp

            @foreach ($langkah as $i => $item)
                <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.{{ $i + 1 }}s" style="margin-bottom:25px;">
                    <div style="background:#fff;border-radius:12px;padding:28px 24px;height:100%;box-shadow:0 5px 20px rgba(0,0,0,0.06);">
                        <div style="width:40px;height:40px;border-radius:10px;background:#0d47a1;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:17px;margin-bottom:15px;">{{ $i + 1 }}</div>
                        <h4 style="font-weight:700;font-size:18px;margin-bottom:8px;">{{ $item['judul'] }}</h4>
                        <p style="color:#555;margin:0;line-height:1.8;font-size:15px;">{!! $item['teks'] !!}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div style="background:#fce4ec;border-radius:10px;padding:18px 22px;margin-top:10px;border-left:5px solid #c62828;">
                    <p style="margin:0;color:#c62828;font-size:15px;font-weight:600;line-height:1.8;">
                        <i class="fa-solid fa-triangle-exclamation" style="margin-right:6px;"></i>
                        Kolom kode referral hanya muncul <strong>{{ \App\Support\Referral::waktuIsi() }}</strong>. Lewat dari tahap itu, kodenya tidak dapat dimasukkan lagi dan potongannya tidak bisa diproses mundur.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PENUTUP -->
<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <div style="background:linear-gradient(135deg,#0d2b1f,#1b3a2f);border-radius:16px;padding:45px 35px;text-align:center;">
                    <p style="color:rgba(255,255,255,0.55);font-size:12px;letter-spacing:3px;text-transform:uppercase;margin-bottom:10px;">Kode Referral Khusus Aparatur</p>
                    <p style="color:#f0c040;font-size:36px;font-weight:800;letter-spacing:2px;margin-bottom:15px;word-break:break-all;">unsia.tubel</p>
                    <p style="color:rgba(255,255,255,0.8);font-size:16px;line-height:1.8;margin-bottom:25px;">Untuk jalur <strong>Alih Jenjang dan Transfer</strong>, Tugas Belajar maupun Izin Belajar. Sampaikan latar belakang pendidikan dan instansi Anda, agar kami bisa membantu mengarahkan &mdash; termasuk kalau ternyata jalur Reguler yang lebih sesuai.</p>
                    <a href="{{ \App\Support\Telepon::tautanWa(config('kontak.cs.wa'), 'Halo, saya ASN/TNI/Polri dan ingin bertanya tentang kode referral unsia.tubel') }}"
                       target="_blank" rel="noopener noreferrer" class="btn_two" style="display:inline-block;margin:5px;">
                        <i class="fa-brands fa-whatsapp" style="margin-right:6px;"></i>Konsultasi via WhatsApp
                    </a>
                    <a href="{{ route('minta-dihubungi') }}" class="btn_two" style="display:inline-block;margin:5px;">Minta Dihubungi</a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <p style="color:#888;font-size:13px;line-height:1.8;margin-top:25px;">
                    UNSIA Story adalah media pemasaran digital yang membantu calon mahasiswa mendaftar ke Universitas Siber Asia,
                    dan bukan bagian dari kampus. Pendaftaran, seleksi, penilaian konversi mata kuliah, dan penetapan kelulusan
                    sepenuhnya merupakan kewenangan universitas. Pengurusan Tugas Belajar dan Izin Belajar merupakan kewenangan
                    instansi masing-masing. Portal pendaftaran resmi:
                    <a href="{{ \App\Support\Pendaftaran::portal() }}" target="_blank" rel="noopener noreferrer" style="color:#2c7aff;font-weight:600;">{{ \App\Support\Pendaftaran::portalLabel() }}</a>.
                </p>
            </div>
        </div>
    </div>
</section>

@endsection

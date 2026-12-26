@extends('layouts.app')

@section('title', 'Bantuan Pendidikan — UNSIA Story Support | UNSIA Story')
@section('description', 'Bantuan dana pendidikan dari UNSIA Story untuk mahasiswa Universitas Siber Asia pengguna kode referral unsia.my.id atau unsia.tubel. Diajukan di semester 2 dengan syarat IPS semester 1 minimal 3,50.')
@section('keywords', 'bantuan pendidikan unsia, unsia story support, bantuan biaya kuliah unsia, beasiswa unsia story, bantuan dana pendidikan mahasiswa unsia')

@section('hero')
    @include('partials.page-hero', [
        'title' => 'Bantuan Pendidikan',
        'crumbs' => ['Beranda' => route('home'), 'Bantuan Pendidikan' => null],
    ])
@endsection

@section('styles')
<style>
    /* Alur tahapan: garis menurun dengan bulatan bernomor di sisi kiri. */
    .bp-alur { position: relative; padding-left: 58px; }
    .bp-alur::before {
        content: ''; position: absolute; left: 21px; top: 10px; bottom: 10px;
        width: 2px; background: linear-gradient(#2c7aff, #e3f2fd);
    }
    .bp-langkah { position: relative; margin-bottom: 28px; }
    .bp-langkah:last-child { margin-bottom: 0; }
    .bp-nomor {
        position: absolute; left: -58px; top: 0;
        width: 44px; height: 44px; border-radius: 50%;
        background: #fff; border: 2px solid #2c7aff; color: #2c7aff;
        display: flex; align-items: center; justify-content: center;
        font-size: 17px; z-index: 1;
    }
    .bp-langkah h4 { font-weight: 700; font-size: 18px; margin-bottom: 6px; color: #0d1b2a; }
    .bp-langkah p { color: #555; line-height: 1.8; margin: 0; }

    /* Tanya-jawab. Memakai <details> bawaan peramban: tidak butuh JavaScript,
       tetap bisa dibuka kalau skrip gagal termuat, dan isinya tetap terbaca
       mesin pencari walau sedang tertutup. */
    .bp-tanya {
        background: #fff; border: 1px solid #e8ecf1; border-radius: 10px;
        margin-bottom: 10px; overflow: hidden;
    }
    .bp-tanya > summary {
        cursor: pointer; padding: 16px 20px; font-weight: 600; color: #0d1b2a;
        list-style: none; display: flex; align-items: flex-start; gap: 12px;
        line-height: 1.6;
    }
    .bp-tanya > summary::-webkit-details-marker { display: none; }
    .bp-tanya > summary::after {
        content: '\f078'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
        margin-left: auto; color: #2c7aff; font-size: 13px; transition: transform .2s;
    }
    .bp-tanya[open] > summary::after { transform: rotate(180deg); }
    .bp-tanya[open] > summary { background: #f0f4ff; }
    .bp-tanya .bp-no {
        flex-shrink: 0; min-width: 26px; height: 26px; border-radius: 6px;
        background: #e3f2fd; color: #1565c0; font-size: 12px; font-weight: 700;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .bp-jawab { padding: 0 20px 18px 58px; color: #555; line-height: 1.9; }

    @media (max-width: 575.98px) {
        .bp-alur { padding-left: 46px; }
        .bp-alur::before { left: 15px; }
        .bp-nomor { left: -46px; width: 32px; height: 32px; font-size: 14px; }
        .bp-jawab { padding-left: 20px; }
    }
</style>
@endsection

@section('content')

<!-- APA INI -->
<section class="section-padding">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <h4 style="color:#2c7aff;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">UNSIA Story Support</h4>
                <h2 style="font-weight:700;font-size:32px;margin-bottom:20px;">Nilai Bagus di Semester Pertama, Kami Bantu Biayanya</h2>

                {{-- Dua kalimat pembuka diambil dari FAQ nomor 1 dan 2, supaya
                     bunyinya sama dengan yang dijawab tim lewat WhatsApp. --}}
                <p style="color:#555;font-size:16px;line-height:1.8;margin-bottom:15px;">{{ $program['faq'][0]['jawab'] }}</p>
                <p style="color:#555;font-size:16px;line-height:1.8;margin-bottom:15px;">{{ $program['faq'][1]['jawab'] }}</p>

                <div style="background:#e3f2fd;border-radius:12px;padding:20px 25px;margin-top:25px;border-left:5px solid #2c7aff;">
                    <p style="margin:0;color:#0d47a1;font-size:15px;line-height:1.8;">
                        <i class="fa-solid fa-circle-info" style="margin-right:6px;"></i>
                        Besaran bantuan dan jumlah penerimanya diumumkan saat periode dibuka, bersama syarat dan ketentuan yang berlaku.
                    </p>
                </div>
            </div>

            <div class="col-lg-5 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s">
                <div style="background:linear-gradient(135deg,#0d1b2a,#1a2d4a);border-radius:16px;padding:35px 30px;">
                    <p style="color:rgba(255,255,255,0.55);font-size:12px;letter-spacing:2px;text-transform:uppercase;margin-bottom:20px;">Syarat Utamanya</p>

                    <div style="display:flex;align-items:baseline;gap:10px;margin-bottom:6px;">
                        <span style="color:#f0c040;font-size:48px;font-weight:800;line-height:1;">{{ $program['ips_minimal'] }}</span>
                        <span style="color:rgba(255,255,255,0.6);font-size:18px;">/ {{ $program['skala_nilai'] }}</span>
                    </div>
                    <p style="color:#fff;font-size:16px;margin-bottom:25px;">Indeks Prestasi Semester 1</p>

                    <div style="border-top:1px solid rgba(255,255,255,0.15);padding-top:20px;">
                        <p style="color:rgba(255,255,255,0.55);font-size:12px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Kode Referral yang Berhak</p>
                        @foreach ($program['kode'] as $kode)
                            <p style="color:#f0c040;font-size:20px;font-weight:700;margin:0 0 4px;">{{ $kode }}</p>
                        @endforeach
                        <p style="color:rgba(255,255,255,0.5);font-size:13px;margin:8px 0 0;">unsia.tubel untuk ASN, TNI, dan Polri</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ALUR -->
<section class="section-padding" style="background:#f8f9fa;">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" style="margin-bottom:45px;">
                <h4 style="color:#2c7aff;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Mekanisme</h4>
                <h2 style="font-weight:700;font-size:32px;">Enam Tahap, dari Mendaftar sampai Cair</h2>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9 col-md-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s">
                <div class="bp-alur">
                    @foreach ($program['tahapan'] as $i => $tahap)
                        <div class="bp-langkah">
                            <div class="bp-nomor"><i class="fa-solid {{ $tahap['ikon'] }}"></i></div>
                            <h4>{{ $i + 1 }}. {{ $tahap['judul'] }}</h4>
                            <p>{{ $tahap['teks'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9 col-md-12">
                <div style="background:#fff3e0;border-radius:12px;padding:18px 22px;margin-top:35px;border-left:5px solid #ff9800;">
                    <p style="margin:0;color:#555;font-size:15px;line-height:1.8;">
                        <strong style="color:#e65100;">Memenuhi syarat belum berarti pasti menerima.</strong>
                        Penetapan dilakukan setelah seluruh pengajuan pada periode itu diperiksa, dengan mempertimbangkan keabsahan bukti dan ketersediaan dana pada periode berjalan.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- YANG DISIAPKAN -->
<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" style="margin-bottom:40px;">
                <h2 style="font-weight:700;font-size:32px;">Yang Perlu Disiapkan</h2>
            </div>
        </div>

        <div class="row">
            @php
                $siap = [
                    ['ikon' => 'fa-id-card', 'judul' => 'Akun unsia.my.id', 'teks' => 'Menu pengajuan muncul di akun Anda saat periode dibuka. Data Anda terdaftar setelah perkuliahan semester 1 berjalan.'],
                    ['ikon' => 'fa-file-image', 'judul' => 'Tangkapan Layar KHS', 'teks' => 'Dari portal resmi UNSIA, dalam satu gambar yang memperlihatkan nama, NIM, nilai IPS, serta nama atau alamat portalnya. Jangan dipotong.'],
                    ['ikon' => 'fa-file-arrow-up', 'judul' => 'JPG, PNG, atau PDF', 'teks' => 'Ukuran berkas maksimal 5 MB.'],
                    ['ikon' => 'fa-whatsapp', 'merek' => true, 'judul' => 'Nomor WhatsApp Aktif', 'teks' => 'Dipakai untuk menyampaikan jadwal wawancara, sekurang-kurangnya 2x24 jam sebelumnya.'],
                ];
            @endphp

            @foreach ($siap as $i => $item)
                <div class="col-lg-3 col-md-6 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.{{ $i + 1 }}s" style="margin-bottom:25px;">
                    <div style="background:#fff;border:1px solid #e8ecf1;border-radius:12px;padding:28px 24px;height:100%;">
                        <i class="{{ ($item['merek'] ?? false) ? 'fa-brands' : 'fa-solid' }} {{ $item['ikon'] }}" style="font-size:28px;color:#2c7aff;margin-bottom:15px;"></i>
                        <h4 style="font-weight:700;font-size:17px;margin-bottom:8px;color:#0d1b2a;">{{ $item['judul'] }}</h4>
                        <p style="color:#666;margin:0;line-height:1.8;font-size:14px;">{{ $item['teks'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- TANYA JAWAB -->
<section class="section-padding" style="background:#f8f9fa;">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" style="margin-bottom:40px;">
                <h4 style="color:#2c7aff;font-size:14px;letter-spacing:2px;text-transform:uppercase;margin-bottom:10px;">Tanya Jawab</h4>
                <h2 style="font-weight:700;font-size:32px;">{{ count($program['faq']) }} Pertanyaan yang Sering Masuk</h2>
                <p style="color:#666;font-size:15px;margin-top:12px;">Klik pertanyaannya untuk membuka jawaban.</p>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9 col-md-12">
                @foreach ($faqPerKelompok as $kelompok => $butir)
                    <h3 style="font-weight:700;font-size:20px;color:#0d1b2a;margin:35px 0 15px;">{{ $kelompok }}</h3>

                    @foreach ($butir as $item)
                        <details class="bp-tanya">
                            <summary>
                                <span class="bp-no">{{ $item['no'] }}</span>
                                <span>{{ $item['tanya'] }}</span>
                            </summary>
                            <div class="bp-jawab">{{ $item['jawab'] }}</div>
                        </details>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- PENUTUP -->
<section class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s">
                <div style="background:linear-gradient(135deg,#0d1b2a,#1a2d4a);border-radius:16px;padding:45px 35px;text-align:center;">
                    <h3 style="color:#fff;font-size:26px;font-weight:700;margin-bottom:12px;">Belum Mendaftar ke UNSIA?</h3>
                    <p style="color:rgba(255,255,255,0.75);font-size:16px;line-height:1.8;margin-bottom:25px;">
                        Pakai kode referral <strong style="color:#f0c040;">unsia.my.id</strong> &mdash;
                        atau <strong style="color:#f0c040;">unsia.tubel</strong> bagi ASN, TNI, dan Polri
                        yang masuk lewat jalur Alih Jenjang.
                        Kodenya diisi {{ \App\Support\Referral::waktuIsi() }}.
                    </p>
                    <a href="{{ route('referral') }}" class="btn_two" style="display:inline-block;margin:5px;">Pelajari Kode Referral</a>
                    <a href="{{ \App\Support\Telepon::tautanWa(config('kontak.cs.wa'), 'Halo, saya ingin bertanya tentang Bantuan Pendidikan UNSIA Story Support') }}"
                       target="_blank" rel="noopener noreferrer" class="btn_two" style="display:inline-block;margin:5px;">
                        <i class="fa-brands fa-whatsapp" style="margin-right:6px;"></i>Tanya lewat WhatsApp
                    </a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <p style="color:#888;font-size:13px;line-height:1.8;margin-top:25px;">
                    Program ini diselenggarakan dan dibiayai sepenuhnya oleh UNSIA Story. Universitas Siber Asia tidak membiayai
                    dan tidak ikut menentukan penerimanya. Ketentuan mengenai data yang Anda kirimkan tercantum pada halaman
                    <a href="{{ route('kebijakan-privasi') }}" style="color:#2c7aff;font-weight:600;">Kebijakan Privasi</a>.
                </p>
            </div>
        </div>
    </div>
</section>

@endsection

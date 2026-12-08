@extends('layouts.app')

@section('title', 'Kebijakan Privasi - UNSIA Story')
@section('description', 'Kebijakan Privasi UNSIA Story: data apa yang kami kumpulkan, untuk apa dipakai, bagaimana kami melindunginya, dan hak Anda atas data tersebut.')
@section('keywords', 'kebijakan privasi unsia story, perlindungan data pribadi, UU PDP')

@section('styles')
<style>
.kp-wrap { max-width: 860px; margin: 0 auto; }
.kp-wrap h2 { font-size: 22px; font-weight: 800; color: #0d1b2a; margin: 36px 0 14px; }
.kp-wrap h2:first-of-type { margin-top: 0; }
.kp-wrap h3 { font-size: 17px; font-weight: 700; color: #0d1b2a; margin: 24px 0 10px; }
.kp-wrap p, .kp-wrap li { color: #40506a; font-size: 15px; line-height: 1.85; }
.kp-wrap ul, .kp-wrap ol { padding-left: 22px; margin-bottom: 16px; }
.kp-wrap li { margin-bottom: 8px; }
.kp-wrap a { color: #2c7aff; }

.kp-tanggal {
    background: #f6f8fb;
    border-left: 4px solid #f0c040;
    border-radius: 0 10px 10px 0;
    padding: 14px 20px;
    margin-bottom: 32px;
    font-size: 14px;
    color: #40506a;
}

.kp-tabel { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px; }
.kp-tabel th, .kp-tabel td { border: 1px solid #e3e8ef; padding: 12px 14px; text-align: left; vertical-align: top; }
.kp-tabel th { background: #f6f8fb; font-weight: 700; color: #0d1b2a; }
.kp-tabel td { color: #40506a; line-height: 1.7; }

.kp-kotak {
    background: #fff8e6;
    border: 1px solid #f3dca0;
    border-radius: 10px;
    padding: 18px 22px;
    margin: 24px 0;
    font-size: 14px;
    color: #5b4a1a;
}

.kp-kontak {
    background: #0d1b2a;
    border-radius: 14px;
    padding: 28px;
    color: #fff;
    margin-top: 40px;
}

.kp-kontak h3 { color: #f0c040; margin-top: 0; }
.kp-kontak p, .kp-kontak li { color: #c3cedd; }
.kp-kontak a { color: #f0c040; }

@media (max-width: 767px) {
    /* Tabel dibiarkan bisa digeser mendatar, bukan dipaksa muat: isinya
       kalimat, dan memeras tiga kolom ke lebar ponsel membuat tiap sel
       menjadi satu kata per baris. */
    .kp-gulir { overflow-x: auto; }
    .kp-tabel { min-width: 540px; }
}
</style>
@endsection

@section('hero')
    @include('partials.page-hero', ['title' => 'Kebijakan Privasi', 'crumbs' => ['Kebijakan Privasi' => null]])
@endsection

@section('content')

<section style="padding: 70px 0;">
    <div class="container">
        <div class="kp-wrap">

            <div class="kp-tanggal">
                <strong>Berlaku sejak {{ $berlakuSejak }}.</strong><br>
                {{-- Pengelolanya disebut sebagai tim, bukan dengan nama perorangan.
                     Karena itu nilainya tidak diambil dari config('kontak.bisnis.nama'),
                     yang memuat nama penanggung jawab usaha dan dipakai pada
                     disclaimer di footer. --}}
                Kebijakan ini menjelaskan bagaimana <strong>Tim UNSIA Story</strong>, pengelola situs
                <strong>unsia.my.id</strong> (“UNSIA Story”, “kami”), mengumpulkan, memakai, dan melindungi
                data pribadi Anda.
            </div>

            <div class="kp-kotak">
                <strong>Siapa kami.</strong> unsia.my.id dikelola secara independen oleh
                Tim UNSIA Story sebagai mitra pemasaran resmi Universitas Siber Asia.
                Situs ini <strong>bukan</strong> situs resmi universitas, dan kami
                <strong>bukan</strong> pengendali data atas sistem akademik universitas. Pendaftaran
                mahasiswa baru dilakukan di portal resmi
                <a href="https://pmb.unsia.ac.id" target="_blank" rel="noopener">pmb.unsia.ac.id</a>,
                yang memiliki kebijakan privasinya sendiri. Kebijakan ini hanya berlaku untuk data yang
                Anda berikan kepada kami melalui unsia.my.id.
            </div>

            <h2>1. Data yang kami kumpulkan</h2>

            <p>
                Sebagian besar data kami terima langsung dari Anda saat Anda mengisi formulir di situs
                ini. Sebagian lagi — yaitu data mahasiswa yang mendaftar memakai kode referal kami —
                kami catat dari data pendaftaran, bukan dari Anda langsung; rinciannya ada pada baris
                terakhir tabel di bawah. Selebihnya hanya data teknis yang tercatat otomatis saat Anda
                membuka situs. <strong>Kami tidak membeli data dari pihak mana pun.</strong>
            </p>

            <div class="kp-gulir">
                <table class="kp-tabel">
                    <thead>
                        <tr>
                            <th style="width: 30%;">Kapan terkumpul</th>
                            <th style="width: 40%;">Data</th>
                            <th style="width: 30%;">Untuk apa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Anda mengisi formulir <strong>Minta Dihubungi</strong> atau formulir
                                permintaan dihubungi di beranda</td>
                            <td>Nama, nomor HP, email, rentang waktu Anda bisa dihubungi</td>
                            <td>Menghubungi Anda untuk menjawab pertanyaan seputar perkuliahan dan
                                pendaftaran</td>
                        </tr>
                        <tr>
                            <td>Anda memakai <strong>Konversi Mata Kuliah</strong></td>
                            <td>Nama, email, nomor WhatsApp, daftar mata kuliah yang Anda masukkan,
                                program studi hasil pencocokan</td>
                            <td>Mengirimkan hasil konversi dan menindaklanjutinya</td>
                        </tr>
                        <tr>
                            <td>Anda <strong>mendaftar event</strong></td>
                            <td>Nama, email, nomor WhatsApp, asal kota</td>
                            <td>Mengelola kepesertaan dan mengirim informasi acara</td>
                        </tr>
                        <tr>
                            <td>Anda <strong>membuat akun</strong> dan melengkapi profil</td>
                            <td>Kata sandi (tersimpan sebagai hash, lihat butir 3), foto profil
                                (opsional), waktu login terakhir</td>
                            <td>Memberi Anda akses ke profil dan fitur cashback</td>
                        </tr>
                        <tr>
                            <td>Anda <strong>mendaftar ke UNSIA memakai kode referal kami</strong></td>
                            <td>NIM, nama, email, program studi, tahun ajar, gelombang, dan jalur masuk
                                (Reguler, Alih Jenjang dan Transfer, atau Beasiswa)</td>
                            <td>Mencatat bahwa Anda berhak atas cashback, dan memverifikasinya saat
                                Anda mengajukan pencairan</td>
                        </tr>
                        <tr>
                            <td>Anda <strong>mengajukan cashback</strong></td>
                            <td>Metode pencairan, nama bank atau e-wallet, nomor rekening atau nomor
                                telepon, nama pemilik (diambil dari data Anda, tidak diketik ulang)</td>
                            <td>Mentransfer cashback kepada Anda dan mencatat pembayarannya</td>
                        </tr>
                        <tr>
                            <td>Anda <strong>mengunjungi situs</strong></td>
                            <td>Alamat IP, jenis peramban, halaman yang dibuka, cookie sesi</td>
                            <td>Menjaga keamanan, membatasi penyalahgunaan formulir, dan mengukur lalu
                                lintas</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3>Tentang data mahasiswa pemakai kode referal</h3>

            <p>
                Cashback yang kami berikan melekat pada pemakaian kode referal saat Anda mendaftar ke
                UNSIA. Agar kami bisa mengetahui siapa saja yang berhak, data pendaftaran mahasiswa
                yang memakai kode kami dicatat ke dalam sistem ini oleh administrator kami — jadi
                data itu sudah ada sebelum Anda sendiri membuat akun.
            </p>

            <p>
                Yang dicatat hanya data yang diperlukan untuk memastikan hak cashback dan menghubungi
                Anda: NIM, nama, email, program studi, periode masuk, dan jalur masuk. Kami
                <strong>tidak</strong> mencatat nilai, transkrip, riwayat akademik, data pembayaran
                kuliah, atau apa pun dari sistem akademik universitas.
            </p>

            <p>
                Bila Anda tidak ingin data Anda kami simpan, Anda dapat memintanya dihapus lewat kontak
                di bagian akhir halaman ini. Perlu diketahui, penghapusan itu membuat kami tidak lagi
                punya dasar untuk memverifikasi hak cashback Anda.
            </p>

            <p>
                <strong>Kami tidak pernah meminta</strong> nomor PIN, kata sandi perbankan, kode OTP,
                foto kartu ATM, atau data kartu kredit. Bila ada yang meminta hal itu mengatasnamakan
                kami, itu bukan kami — laporkan ke
                <a href="https://wa.me/{{ config('kontak.cs.wa') }}" target="_blank" rel="noopener">WhatsApp resmi kami</a>.
            </p>

            <h2>2. Dasar dan tujuan pemakaian</h2>

            <p>
                Kami memproses data Anda berdasarkan <strong>persetujuan</strong> yang Anda berikan saat
                mengisi formulir, dan untuk <strong>memenuhi perjanjian</strong> dengan Anda — misalnya
                membayarkan cashback yang Anda ajukan. Data dipakai hanya untuk:
            </p>

            <ul>
                <li>menghubungi Anda dan menjawab pertanyaan yang Anda ajukan;</li>
                <li>mengelola akun, profil, dan pengajuan cashback Anda;</li>
                <li>mengirim informasi seputar program studi, biaya, dan jadwal pendaftaran, bila Anda
                    meminta dihubungi;</li>
                <li>menjaga keamanan situs dan mencegah penyalahgunaan;</li>
                <li>memenuhi kewajiban hukum, bila ada.</li>
            </ul>

            <p>
                <strong>Kami tidak menjual, menyewakan, atau memperdagangkan data pribadi Anda kepada
                siapa pun.</strong>
            </p>

            <h2>3. Bagaimana kami melindunginya</h2>

            <p>Perlindungan yang kami terapkan pada sistem ini:</p>

            <ul>
                <li><strong>Sambungan terenkripsi.</strong> Seluruh halaman dan pengiriman formulir
                    berjalan di atas HTTPS/TLS.</li>
                <li><strong>Kata sandi tidak pernah disimpan apa adanya.</strong> Yang tersimpan hanya
                    hasil hash bcrypt, yang tidak bisa dikembalikan menjadi kata sandi aslinya — termasuk
                    oleh kami.</li>
                <li><strong>Berkas sensitif disimpan di luar folder publik.</strong> Bukti transfer dan
                    dokumen yang Anda unggah tidak bisa dibuka lewat URL langsung; hanya pemilik datanya
                    dan administrator yang berwenang yang bisa mengaksesnya, melalui pemeriksaan hak
                    akses di setiap permintaan.</li>
                <li><strong>Akses dibatasi menurut peran.</strong> Panel pengelolaan hanya bisa dibuka
                    oleh akun administrator. Mahasiswa hanya bisa melihat datanya sendiri, dan permintaan
                    atas data milik orang lain ditolak.</li>
                <li><strong>Pembatasan percobaan.</strong> Percobaan masuk dibatasi per akun dan per
                    alamat IP untuk menghambat penebakan kata sandi, dan pengiriman formulir publik
                    dibatasi per alamat IP.</li>
                <li><strong>Perlindungan CSRF</strong> pada setiap formulir, sehingga situs lain tidak
                    bisa mengirimkan perubahan atas nama Anda.</li>
                <li><strong>Jejak audit yang tidak diubah.</strong> Setiap peristiwa pada pengajuan
                    cashback — diajukan, disetujui, ditolak, dibayar — dicatat beserta pelaku dan
                    waktunya, dan catatan itu tidak pernah disunting setelah ditulis.</li>
                <li><strong>Pengumpulan data seperlunya.</strong> Kami berhenti menanyakan data yang
                    ternyata tidak kami butuhkan. Contohnya nama pemilik rekening, yang kini diambil dari
                    data akademik Anda alih-alih diketik ulang.</li>
            </ul>

            <p>
                Walau begitu, tidak ada sistem yang sepenuhnya kebal. Kami tidak bisa menjanjikan
                keamanan mutlak, tetapi kami berkomitmen memberi tahu Anda dan otoritas yang berwenang
                <strong>paling lambat 3×24 jam</strong> bila terjadi kegagalan perlindungan data pribadi
                yang berdampak pada Anda, sebagaimana diatur UU PDP.
            </p>

            <h2>4. Pihak ketiga</h2>

            <h3>Layanan analitik dan periklanan</h3>

            <p>
                Situs ini memakai layanan berikut, yang menempatkan cookie dan dapat menerima data
                penggunaan seperti halaman yang Anda buka, alamat IP, dan pengenal perangkat:
            </p>

            <ul>
                <li><strong>Google Analytics dan Google Ads</strong> —
                    <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">kebijakan privasi Google</a></li>
                <li><strong>Meta Pixel (Facebook/Instagram)</strong> —
                    <a href="https://www.facebook.com/privacy/policy" target="_blank" rel="noopener">kebijakan privasi Meta</a></li>
                <li><strong>TikTok Pixel</strong> —
                    <a href="https://www.tiktok.com/legal/page/row/privacy-policy/id" target="_blank" rel="noopener">kebijakan privasi TikTok</a></li>
            </ul>

            <p>
                Layanan ini dipakai untuk mengukur lalu lintas dan menilai efektivitas iklan. Kami tidak
                mengirimkan nama, nomor HP, email, atau data rekening Anda kepada mereka.
            </p>

            <h3>Pihak lain</h3>

            <ul>
                <li><strong>Penyedia hosting</strong>, yang menyimpan basis data dan berkas situs ini.</li>
                <li><strong>Penyedia layanan email</strong>, untuk mengirim email dari situs ini.</li>
                <li><strong>Universitas Siber Asia</strong>, hanya bila diperlukan untuk memverifikasi
                    status pendaftaran atau pemakaian kode referal Anda.</li>
                <li><strong>Aparat penegak hukum</strong>, bila diwajibkan oleh peraturan yang berlaku.</li>
            </ul>

            <h2>5. Cookie</h2>

            <p>Situs ini memakai dua jenis cookie:</p>

            <ul>
                <li><strong>Cookie yang diperlukan</strong> — menjaga sesi login Anda dan melindungi
                    formulir dari pemalsuan permintaan. Tanpa cookie ini, Anda tidak bisa masuk ke akun.</li>
                <li><strong>Cookie analitik dan iklan</strong> — ditempatkan oleh Google, Meta, dan
                    TikTok sebagaimana disebut di atas.</li>
            </ul>

            <p>
                Anda bisa memblokir atau menghapus cookie lewat pengaturan peramban Anda. Memblokir
                cookie yang diperlukan akan membuat fitur akun tidak berfungsi, tetapi halaman informasi
                tetap bisa dibaca.
            </p>

            <h2>6. Berapa lama data disimpan</h2>

            <ul>
                <li><strong>Permintaan dihubungi dan data calon mahasiswa</strong> disimpan selama masih
                    relevan untuk menindaklanjuti minat Anda, dan dihapus atas permintaan Anda.</li>
                <li><strong>Data akun mahasiswa</strong> disimpan selama akun Anda aktif.</li>
                <li><strong>Catatan cashback dan bukti transfernya</strong> disimpan sebagai bukti
                    pembayaran. Bagian ini sengaja tidak dihapus walaupun diminta: ia adalah catatan
                    keuangan atas uang yang benar-benar berpindah, dan menghapusnya akan menghilangkan
                    bukti yang justru melindungi kedua pihak bila kelak ada sengketa.</li>
            </ul>

            <h2>7. Hak Anda</h2>

            <p>
                Berdasarkan Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi, Anda
                berhak untuk:
            </p>

            <ul>
                <li>mengetahui data apa saja tentang Anda yang kami simpan, dan meminta salinannya;</li>
                <li>meminta perbaikan data yang keliru atau sudah tidak berlaku;</li>
                <li>meminta penghapusan data Anda, dengan pengecualian catatan keuangan pada butir 6;</li>
                <li>menarik persetujuan Anda dan berhenti dihubungi, kapan saja;</li>
                <li>mengajukan keberatan atas cara kami memproses data Anda.</li>
            </ul>

            <p>
                Permintaan dapat Anda sampaikan lewat kontak di bawah. Kami akan menanggapinya
                <strong>paling lambat 3×24 jam</strong> pada hari kerja. Untuk melindungi Anda, kami akan
                memastikan lebih dulu bahwa permintaan itu memang datang dari Anda.
            </p>

            <h2>8. Anak-anak</h2>

            <p>
                Layanan ini ditujukan bagi calon mahasiswa dan mahasiswa, yang pada umumnya berusia 17
                tahun ke atas. Kami tidak dengan sengaja mengumpulkan data anak di bawah 18 tahun tanpa
                persetujuan orang tua atau walinya. Bila Anda orang tua atau wali dan mengetahui anak
                Anda memberikan data kepada kami, hubungi kami agar datanya dihapus.
            </p>

            <h2>9. Perubahan kebijakan</h2>

            <p>
                Kebijakan ini dapat kami perbarui. Setiap perubahan akan tampak pada tanggal berlaku di
                bagian atas halaman ini. Perubahan yang mendasar akan kami beri tahukan lewat kontak yang
                Anda berikan.
            </p>

            <div class="kp-kontak">
                <h3>Hubungi kami</h3>
                <p>
                    Untuk pertanyaan, permintaan akses, perbaikan, atau penghapusan data pribadi Anda:
                </p>
                {{-- Alamat kantor sengaja tidak dicantumkan di sini. Email dan
                     WhatsApp sudah cukup sebagai saluran permintaan data, dan
                     keduanya ditanggapi jauh lebih cepat daripada surat. --}}
                <ul>
                    <li><strong>Pengelola:</strong> Tim UNSIA Story</li>
                    <li><strong>Email:</strong>
                        <a href="mailto:{{ config('kontak.bisnis.email') }}">{{ config('kontak.bisnis.email') }}</a></li>
                    <li><strong>WhatsApp:</strong>
                        <a href="https://wa.me/{{ config('kontak.cs.wa') }}" target="_blank" rel="noopener">{{ config('kontak.cs.telepon') }}</a></li>
                </ul>
            </div>

        </div>
    </div>
</section>

@endsection

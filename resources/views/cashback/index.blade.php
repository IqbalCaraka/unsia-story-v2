@extends('layouts.admin')

@section('title', 'Cashback')
@section('page-title', 'Cashback')

@section('styles')
<style>
/* Dropdown yang bisa dicari. Dibuat sendiri, tanpa pustaka tambahan: yang
   dibutuhkan hanya menyaring satu daftar, sementara pustaka seperti Select2
   membawa jQuery dan berkas CSS-nya sendiri — berat untuk satu isian. */
.cari-dropdown { position: relative; }

.cari-dropdown-daftar {
    position: absolute;
    z-index: 1050;
    left: 0;
    right: 0;
    max-height: 15rem;
    overflow-y: auto;
    margin-top: 2px;
    padding: 0.25rem 0;
    background: #fff;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    box-shadow: 0 0.5rem 1rem rgba(13, 27, 42, 0.12);
    list-style: none;
}

.cari-dropdown-daftar li {
    padding: 0.45rem 0.85rem;
    cursor: pointer;
    font-size: 0.925rem;
}

/* Satu kelas untuk disentuh tetikus maupun panah papan tuts, supaya baris
   yang aktif tidak pernah terlihat dua di saat yang sama. */
.cari-dropdown-daftar li.aktif { background-color: #f0c040; color: #0d1b2a; }

.cari-dropdown-kosong { padding: 0.65rem 0.85rem; color: #6c7a90; font-size: 0.875rem; }
</style>
@endsection

@section('content')

{{-- Langkah lanjutan setelah pengajuan e-wallet tercatat.

     Dipisah dari pesan sukses biasa dan dibuat besar: pengajuannya memang
     sudah tersimpan, tetapi admin belum punya nomor e-wallet mahasiswa, jadi
     pencairannya tidak bisa berjalan sampai pesan ini terkirim. Tombolnya
     tetap tersedia di baris riwayat, supaya yang melewatkannya di sini masih
     bisa mengirim nanti. --}}
@if (session('waCashback'))
    <div class="alert alert-success border-0 d-flex flex-wrap align-items-center gap-3 mb-3">
        <div class="flex-grow-1">
            <div class="fw-bold mb-1">
                <i class="fas fa-circle-check me-1"></i>Satu langkah lagi
            </div>
            <div class="small mb-0">
                Kirim pesan ke admin agar nomor e-wallet Anda bisa ditanyakan. Pesannya
                sudah tertulis, Anda hanya perlu menekan kirim di WhatsApp.
            </div>
        </div>
        {{-- Lewat formulir, bukan tautan biasa: server menandai chat-nya sudah
             dibuka lalu meneruskan ke WhatsApp. Dengan begitu statusnya tetap
             tercatat meski jendela WhatsApp tadi diblokir peramban. --}}
        <form action="{{ session('waCashback') }}" method="POST" target="_blank" class="flex-shrink-0">
            @csrf
            <button type="submit" class="btn btn-success">
                <i class="fab fa-whatsapp me-1"></i>Kirim Pesan ke Admin
            </button>
        </form>
    </div>
@endif

<div class="row g-3">
    {{-- Form pengajuan --}}
    <div class="col-lg-5">
        <div class="card border-0">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-1">Ajukan Cashback</h6>
                <p class="text-muted small mb-3">
                    Nominal cashback ditetapkan per periode oleh kampus, jadi Anda tidak perlu mengisi jumlahnya.
                </p>

                {{-- Cashback hanya bisa diterima sekali. Saat sudah disetujui atau masih
                     diproses, formulirnya tidak ditampilkan sama sekali — menampilkan
                     formulir yang pasti ditolak hanya membuat mahasiswa mengisi sia-sia. --}}
                @if ($klaimPengunci && in_array($klaimPengunci->status, \App\Models\PengajuanCashback::STATUS_DISETUJUI, true))
                    <div class="alert alert-success border-0 small mb-0">
                        <i class="fas fa-circle-check me-1"></i>
                        <strong>Cashback Anda sudah disetujui.</strong>
                        Cashback hanya dapat diterima satu kali, jadi pengajuan baru tidak diperlukan lagi.
                        Rinciannya ada di daftar di bawah.
                    </div>
                @elseif ($klaimPengunci)
                    <div class="alert alert-warning border-0 small mb-0">
                        <i class="fas fa-hourglass-half me-1"></i>
                        <strong>Pengajuan Anda sedang diproses.</strong>
                        Tunggu keputusan admin dulu sebelum mengajukan lagi. Statusnya bisa dilihat di bawah.
                    </div>
                @elseif (! $periode)
                    <div class="alert alert-light border small mb-0">
                        <i class="fas fa-circle-info me-1 text-muted"></i>
                        Data tahun ajar Anda belum terisi, sehingga cashback belum bisa diajukan.
                        Hubungi admin untuk melengkapinya.
                    </div>
                @elseif (! $periodeDibuka)
                    <div class="alert alert-light border small mb-0">
                        <i class="fas fa-circle-info me-1 text-muted"></i>
                        Cashback untuk periode <strong>{{ $periode->label }}</strong> belum dibuka.
                        Hubungi admin bila Anda merasa seharusnya sudah bisa mengajukan.
                    </div>
                @else
                    {{-- Konfirmasinya lewat modal, bukan dialog bawaan peramban:
                         dialog bawaan tidak bisa diatur tampilannya, memotong teks
                         panjang di sebagian peramban, dan terlihat asing dibanding
                         sisa panel. Isinya menyangkut jumlah uang, jadi harus terbaca. --}}
                    <form id="formCashback" action="{{ route('cashback.store') }}" method="POST">
                        @csrf

                        {{-- Penanda jalur pencairan. Formulir ini selalu jalur bank;
                             jalur e-wallet punya formulirnya sendiri di dalam modal,
                             karena ia tidak menanyakan isian bank sama sekali. --}}
                        <input type="hidden" name="metode" value="bank">

                        {{-- Periode ditampilkan, bukan dipilih. Ia sudah tertentu dari data
                             pendaftaran mahasiswa, jadi dropdown hanya membuka peluang salah
                             pilih tanpa memberi manfaat apa pun. --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Periode</label>
                            <div class="form-control bg-light d-flex justify-content-between align-items-center">
                                <span>{{ $periode->label }}</span>
                                <strong class="text-success">{{ $periode->nominal_rupiah }}</strong>
                            </div>
                            <div class="form-text">
                                Diambil dari periode pendaftaran Anda. Kalau keliru, hubungi admin.
                            </div>
                        </div>

                        {{-- Pencairan hanya lewat transfer bank, jadi tidak ada lagi
                             pilihan metode: menanyakan sesuatu yang jawabannya cuma
                             satu hanya menambah langkah tanpa memberi pilihan apa pun. --}}
                        {{-- Nama pemilik rekening tidak ditanyakan — ia pasti harus nama
                             mahasiswa sendiri, jadi diambil langsung dari data
                             pendaftaran. Tetapi justru karena tidak diketik, namanya
                             harus terpampang mencolok.

                             Diletakkan SEBELUM isian bank, bukan sesudahnya: ini syarat
                             yang menentukan rekening mana yang boleh ditulis, jadi harus
                             terbaca sebelum mahasiswa memilih — bukan setelah ia selesai
                             mengisi dan merasa sudah benar. --}}
                        <div class="alert alert-danger border-0 d-flex gap-2 mb-3">
                            <i class="fas fa-triangle-exclamation mt-1"></i>
                            <div>
                                <div class="fw-bold">Rekening harus atas nama Anda sendiri.</div>
                                <div class="small mb-2">
                                    Pilih nama bank dan isi nomor rekening milik Anda, atas nama ini:
                                </div>
                                <div class="bg-white text-dark rounded px-3 py-2 fw-bold text-center"
                                     style="font-size: 1.05rem; letter-spacing: .3px;">
                                    {{ $namaPenerima }}
                                </div>
                                <div class="small mt-2 mb-2">
                                    Rekening atas nama orang lain akan ditolak saat diverifikasi.
                                    Kalau nama di atas keliru, hubungi admin dulu sebelum mengajukan.
                                </div>

                                {{-- Jalan keluarnya disebut DI SINI, bukan hanya di dalam
                                     modal. Mahasiswa yang rekeningnya atas nama orang tua
                                     atau belum punya rekening akan berhenti di isian bank
                                     ini dan tidak berani menekan apa pun — ia tidak tahu
                                     bahwa pilihan e-wallet menunggu di langkah berikutnya,
                                     dan dari sini pilihan itu tidak kelihatan sama sekali. --}}
                                <div class="bg-white text-dark rounded px-3 py-2 small">
                                    <strong>Nomor rekening Anda beda nama, atau belum punya
                                    rekening?</strong>
                                    Isian bank di bawah boleh dibiarkan kosong. Langsung tekan
                                    <strong>Kirim Pengajuan</strong>, lalu pada jendela yang
                                    muncul pilih <strong>Ajukan lewat E-Wallet</strong>
                                    ({{ implode(' atau ', $daftarEwallet) }}).
                                </div>
                            </div>
                        </div>

                        {{-- Dipilih dari daftar, bukan diketik bebas: nama yang ditulis
                             sendiri melahirkan "BCA", "bca", dan "Bank Central Asia"
                             untuk bank yang sama, dan admin harus menebaknya saat
                             mentransfer.

                             <select> aslinya tetap kolom yang terkirim. Skrip di bawah
                             menyembunyikannya lalu memasang kotak pencarian yang
                             menuliskan pilihannya kembali ke <select> ini. Dengan begitu
                             old('penyedia'), pesan galat, dan keadaan tanpa JavaScript
                             semuanya tetap berjalan tanpa penanganan terpisah. --}}
                        <div class="mb-3" data-cari-dropdown>
                            <label for="penyedia" class="form-label fw-semibold">Nama Bank</label>
                            <select class="form-select @error('penyedia') is-invalid @enderror"
                                    id="penyedia" name="penyedia" required>
                                <option value="">— Pilih bank —</option>
                                @foreach ($daftarBank as $bank)
                                    <option value="{{ $bank }}" {{ old('penyedia') === $bank ? 'selected' : '' }}>
                                        {{ $bank }}
                                    </option>
                                @endforeach
                                <option value="{{ $bankLainnya }}" {{ old('penyedia') === $bankLainnya ? 'selected' : '' }}>
                                    {{ $bankLainnya }} (tulis sendiri)
                                </option>
                            </select>
                            @error('penyedia')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Muncul hanya saat "Bank lainnya" dipilih. Daftar bank mustahil
                             lengkap selamanya, dan tanpa jalan keluar ini mahasiswa yang
                             banknya belum tercantum tidak bisa mengajukan sama sekali. --}}
                        <div class="mb-3 {{ old('penyedia') === $bankLainnya ? '' : 'd-none' }}"
                             id="kotakBankLain">
                            <label for="penyedia_lain" class="form-label fw-semibold">Tulis Nama Bank</label>
                            <input type="text" class="form-control @error('penyedia_lain') is-invalid @enderror"
                                   id="penyedia_lain" name="penyedia_lain" value="{{ old('penyedia_lain') }}"
                                   placeholder="Contoh: Bank Sahabat Sampoerna" maxlength="50">
                            @error('penyedia_lain')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="nomor" class="form-label fw-semibold">Nomor Rekening</label>
                            {{-- inputmode hanya memunculkan papan angka di ponsel, ia tidak
                                 menghalangi pengetikan huruf. Penyaringnya ada di skrip
                                 bawah, dan aturan sebenarnya ditegakkan di server. --}}
                            <input type="text" inputmode="numeric" autocomplete="off"
                                   class="form-control @error('nomor') is-invalid @enderror"
                                   id="nomor" name="nomor" value="{{ old('nomor') }}"
                                   placeholder="1234567890" maxlength="20" required
                                   data-hanya-angka>
                            @error('nomor')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                <strong>Angka saja.</strong> Jangan dipisah dengan spasi
                                atau tanda hubung — tulis <code>1234567890</code>,
                                bukan <code>123-456-7890</code>.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="catatan" class="form-label fw-semibold">
                                Catatan <span class="badge bg-light text-muted fw-normal">opsional</span>
                            </label>
                            <textarea class="form-control @error('catatan') is-invalid @enderror"
                                      id="catatan" name="catatan" rows="2">{{ old('catatan') }}</textarea>
                            @error('catatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Nominalnya diambil dari periode, bukan ditulis tetap: besaran
                             cashback berbeda antarperiode, dan angka yang ditulis tetap
                             akan menyesatkan begitu periodenya berganti. --}}
                        <div class="alert alert-warning border-0 small d-flex gap-2 mb-3">
                            <i class="fas fa-circle-exclamation mt-1"></i>
                            <div>
                                <strong>Biaya transfer ditanggung penerima.</strong>
                                Cashback periode ini {{ $periode->nominal_rupiah }}, dan biaya
                                transfer dipotong dari jumlah itu — jadi yang masuk ke rekening
                                Anda sedikit lebih kecil, besarnya tergantung tarif banknya.
                            </div>
                        </div>

                        {{-- Tombolnya membuka modal, bukan langsung mengirim. Pengiriman
                             sebenarnya dilakukan tombol di dalam modal, supaya pesan
                             tentang potongan biaya transfer pasti terbaca dulu. --}}
                        <button type="button" class="btn btn-gold w-100"
                                data-bs-toggle="modal" data-bs-target="#konfirmasiCashback">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Pengajuan
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Riwayat --}}
    <div class="col-lg-7">
        <div class="card border-0">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Riwayat Pengajuan</h6>

                @forelse ($pengajuanList as $p)
                    <div class="border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                            <div>
                                <div class="fw-semibold">
                                    {{ $p->jumlah_rupiah }}
                                    <span class="text-muted fw-normal small">· {{ $p->tahunAjar->label }}</span>
                                </div>
                                <div class="small text-muted">{{ $p->tujuan }}</div>
                                {{-- Jalur pencairannya disebut: pengajuan e-wallet
                                     diurus manual, jadi mahasiswa perlu tahu bahwa
                                     yang ia lihat bukan pengajuan bank biasa. --}}
                                @if ($p->isEwallet())
                                    <div class="mt-1 d-flex flex-wrap gap-1">
                                        <span class="badge bg-light text-muted fw-normal">
                                            <i class="fas fa-wallet me-1"></i>{{ $p->metodeLabel() }}
                                        </span>

                                        {{-- Status chat ditampilkan ke mahasiswa juga, bukan
                                             hanya ke admin: selama ia belum membuka chat,
                                             pengajuannya tidak bisa diproses, dan ia perlu
                                             tahu bahwa bola masih di tangannya. --}}
                                        @if ($p->waSudahDibuka())
                                            <span class="badge bg-success-subtle text-success fw-normal">
                                                <i class="fab fa-whatsapp me-1"></i>Chat sudah dibuka
                                                {{ \App\Support\Waktu::jam($p->wa_dibuka_pada) }}
                                            </span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger fw-normal">
                                                <i class="fab fa-whatsapp me-1"></i>Chat belum dibuka
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <span class="badge bg-{{ $p->statusWarna() }} {{ $p->statusWarna() === 'warning' ? 'text-dark' : '' }}">
                                {{ $p->statusLabel() }}
                            </span>
                        </div>

                        @if ($p->catatan_admin)
                            <div class="small text-muted mb-2">
                                <i class="fas fa-reply fa-flip-vertical me-1"></i>{{ $p->catatan_admin }}
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center">
                            {{-- Sampai ke detik. Pengajuan cashback hanya boleh sekali,
                                 jadi saat ada pertanyaan tentang urutan atau waktu
                                 pengajuan, "29 Nov 2026" saja tidak cukup untuk
                                 menjawabnya. --}}
                            <small class="text-muted">
                                Diajukan {{ \App\Support\Waktu::lengkap($p->created_at) }}
                                @if ($p->dibayar_pada)
                                    · dibayar {{ \App\Support\Waktu::jam($p->dibayar_pada) }}
                                @endif
                            </small>

                            <div class="d-flex gap-2">
                                {{-- Tombol WhatsApp cadangan. Pengajuan e-wallet tidak
                                     bisa dicairkan sampai admin tahu nomornya, jadi
                                     mahasiswa yang melewatkan pesan sesudah mengajukan
                                     harus tetap bisa mengirimnya dari sini. --}}
                                @if ($p->isEwallet() && $p->isMenunggu())
                                    <form action="{{ route('cashback.wa', $p->id) }}" method="POST"
                                          target="_blank">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="fab fa-whatsapp me-1"></i>
                                            {{ $p->waSudahDibuka() ? 'Buka Chat Lagi' : 'Kirim Pesan' }}
                                        </button>
                                    </form>
                                @endif

                                @if ($p->isDibayar() && $p->bukti_path)
                                    {{-- Membuka pratinjau, bukan mengunduh. Unduhan tetap
                                         tersedia dari dalam modalnya. --}}
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                            data-bs-toggle="modal" data-bs-target="#bukti{{ $p->id }}">
                                        <i class="fas fa-file-invoice-dollar me-1"></i>Bukti Transfer
                                    </button>
                                @endif

                                @if ($p->isMenunggu())
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#batal{{ $p->id }}">
                                        Batalkan
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-receipt mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0">Belum ada pengajuan cashback.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modal pratinjau bukti transfer.

     Gambar ditampilkan apa adanya; PDF lewat <object> yang punya penampil
     bawaan peramban. Kalau peramban tidak sanggup menampilkannya, isi
     cadangan di dalam <object> yang muncul, bukan halaman kosong. --}}
@foreach ($pengajuanList->where('status', 'dibayar')->where('bukti_path', '!=', null) as $p)
    <div class="modal fade" id="bukti{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h6 class="modal-title fw-bold">Bukti Transfer</h6>
                        <small class="text-muted">
                            {{ $p->jumlah_rupiah }} · {{ \App\Support\Waktu::jam($p->dibayar_pada) }}
                        </small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body text-center bg-light">
                    @if ($p->buktiGambar())
                        <img src="{{ route('cashback.bukti', $p->id) }}"
                             alt="Bukti transfer {{ $p->jumlah_rupiah }}"
                             class="img-fluid rounded" style="max-height: 70vh;">
                    @elseif ($p->buktiPdf())
                        <object data="{{ route('cashback.bukti', $p->id) }}"
                                type="application/pdf"
                                style="width: 100%; height: 70vh;">
                            <p class="text-muted small mb-0 py-4">
                                Peramban Anda tidak bisa menampilkan PDF di sini.
                                Gunakan tombol Unduh di bawah.
                            </p>
                        </object>
                    @else
                        <p class="text-muted small mb-0 py-4">
                            Berkas {{ $p->bukti_nama }} tidak bisa ditampilkan langsung.
                            Gunakan tombol Unduh di bawah.
                        </p>
                    @endif
                </div>

                <div class="modal-footer">
                    <a href="{{ route('cashback.bukti', [$p->id, 'unduh' => 1]) }}"
                       class="btn btn-outline-secondary">
                        <i class="fas fa-download me-1"></i>Unduh
                    </a>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Modal pembatalan, satu per pengajuan yang masih menunggu. --}}
@foreach ($pengajuanList->where('status', 'menunggu') as $p)
    <div class="modal fade" id="batal{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <form class="modal-content" action="{{ route('cashback.batal', $p->id) }}" method="POST">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Batalkan Pengajuan?</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body small">
                    Pengajuan <strong>{{ $p->jumlah_rupiah }}</strong> ke {{ $p->tujuan }} akan dibatalkan.
                    Anda masih bisa mengajukan lagi setelah ini.
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tidak</button>
                    <button type="submit" class="btn btn-danger">Ya, Batalkan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Modal konfirmasi pengajuan.

     Diletakkan di luar form di atas, dan tombol kirimnya menunjuk ke form itu
     lewat atribut form="formCashback". Dengan begitu modal boleh berada di
     mana saja pada halaman tanpa membuat form bersarang. --}}
@if (! $klaimPengunci && $periode && $periodeDibuka)
    <div class="modal fade" id="konfirmasiCashback" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Konfirmasi Pengajuan Cashback</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <span class="text-muted">Cashback periode {{ $periode->label }}</span>
                        <strong class="fs-5 text-success">{{ $periode->nominal_rupiah }}</strong>
                    </div>

                    {{-- Diulang di sini, bukan hanya di formulir: ini kesempatan terakhir
                         mahasiswa membatalkan sebelum pengajuannya terkirim, dan nama
                         penerima adalah hal yang paling sering jadi sebab penolakan. --}}
                    <div class="alert alert-danger border-0 small mb-2 d-flex gap-2">
                        <i class="fas fa-triangle-exclamation mt-1"></i>
                        <div>
                            Rekening yang Anda tulis harus atas nama
                            <strong>{{ $namaPenerima }}</strong>. Rekening atas nama orang
                            lain akan ditolak saat diverifikasi.
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 small mb-3 d-flex gap-2">
                        <i class="fas fa-circle-exclamation mt-1"></i>
                        <div>
                            <strong>Biaya transfer ditanggung penerima.</strong>
                            Jumlah yang masuk sedikit lebih kecil dari
                            {{ $periode->nominal_rupiah }}, besarnya tergantung tarif banknya.
                        </div>
                    </div>

                    {{-- Jalur e-wallet, untuk mahasiswa yang tidak punya rekening atas
                         nama sendiri — biasanya rekeningnya masih atas nama orang tua.
                         Tanpa ini aturan "harus atas nama sendiri" menjadi jalan buntu
                         baginya: pengajuannya pasti ditolak tanpa ia tahu harus apa.

                         Formulirnya tersendiri dan tidak memuat isian bank, sebab orang
                         yang memilih jalur ini memang tidak bisa mengisinya. Pilihannya
                         tetap tercatat di basis data, jadi admin tahu siapa yang perlu
                         ditangani manual walaupun pesan WhatsApp-nya tidak pernah
                         terkirim. --}}
                    <div class="border rounded bg-light p-3">
                        <div class="small fw-bold mb-1">
                            Tidak punya rekening bank atas nama sendiri?
                        </div>
                        <p class="small text-muted mb-2">
                            Kalau Anda tidak punya rekening, atau rekening Anda atas nama
                            orang lain, pilih jalur ini — isian bank tadi tidak dipakai.
                            Admin akan menghubungi Anda untuk menanyakan nomor e-wallet-nya.
                        </p>

                        {{-- Tombol kirimnya ada di footer, sejajar dengan tombol jalur
                             bank — dua pilihan yang setara memang pantas tampil
                             berdampingan. Yang tinggal di sini hanya pilihan
                             e-wallet-nya, karena ia bagian dari penjelasan. --}}
                        <form id="formEwallet" action="{{ route('cashback.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="metode" value="ewallet">

                            {{-- Diisi skrip saat WhatsApp berhasil dibuka. Tanpa kabar
                                 ini pembukaannya tidak terlacak sama sekali: apa pun
                                 yang terjadi di tab WhatsApp tidak sampai ke server. --}}
                            <input type="hidden" name="wa_dibuka" id="waDibuka" value="0">

                            <div class="d-flex gap-3">
                                @foreach ($daftarEwallet as $i => $ewallet)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio"
                                               name="penyedia" id="ewallet{{ $i }}"
                                               value="{{ $ewallet }}" {{ $i === 0 ? 'checked' : '' }}
                                               data-wa="{{ $tautanWaEwallet[$ewallet] }}"
                                               required>
                                        <label class="form-check-label small" for="ewallet{{ $i }}">
                                            {{ $ewallet }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </form>
                    </div>
                </div>

                <div class="modal-footer d-block">
                    {{-- Dua jalur, dua tombol sejajar. Yang jalur bank diberi warna
                         utama karena itu jalur yang dipakai hampir semua orang;
                         yang e-wallet tetap sama menonjolnya, bukan tersembunyi
                         sebagai tautan kecil. --}}
                    <div class="d-flex gap-2 mb-2">
                        <button type="submit" form="formEwallet" id="tombolAjukanEwallet"
                                class="btn btn-outline-success flex-fill">
                            <i class="fab fa-whatsapp me-1"></i>Ajukan lewat E-Wallet
                        </button>
                        <button type="submit" form="formCashback" id="tombolAjukanBank"
                                class="btn btn-gold flex-fill">
                            <i class="fas fa-paper-plane me-1"></i>Lanjutkan dengan Nomor Rekening
                        </button>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="small text-muted">
                            WhatsApp akan terbuka dengan pesan yang sudah tertulis.
                            Anda tinggal menekan kirim.
                        </span>
                        <button type="button" class="btn btn-sm btn-light flex-shrink-0"
                                data-bs-dismiss="modal">Batal</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@endsection

@section('scripts')
<script>
// Mengubah <select> menjadi dropdown yang bisa dicari.
//
// <select> aslinya tetap kolom yang terkirim — ia hanya disembunyikan, dan
// kotak pencarian menuliskan pilihannya kembali ke sana. Pendekatan ini dipilih
// karena old(), pesan galat, dan keadaan tanpa JavaScript langsung ikut
// berjalan: tanpa skrip ini, yang tampil adalah dropdown biasa yang tetap
// berfungsi penuh, bukan formulir yang rusak.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-cari-dropdown]').forEach(function (wadah) {
        var pilihan = wadah.querySelector('select');
        if (! pilihan) return;

        var opsi = Array.prototype.slice.call(pilihan.options)
            // Opsi berpenanda kosong hanya ajakan "pilih bank", bukan bank.
            .filter(function (o) { return o.value !== ''; })
            .map(function (o) { return { nilai: o.value, label: o.textContent.trim() }; });

        var kotak = document.createElement('div');
        kotak.className = 'cari-dropdown';

        var isian = document.createElement('input');
        isian.type = 'text';
        isian.className = pilihan.className.replace('form-select', 'form-control');
        isian.setAttribute('role', 'combobox');
        isian.setAttribute('aria-expanded', 'false');
        isian.setAttribute('aria-autocomplete', 'list');
        isian.autocomplete = 'off';
        isian.placeholder = 'Cari atau pilih bank…';

        // Kewajibannya dipindah ke isian ini. <select> yang tersembunyi dan
        // bertanda required akan membuat peramban menolak mengirim formulir
        // dengan galat "not focusable" — ia tidak bisa menyorot kolom yang
        // tidak terlihat. Aturan sebenarnya tetap ditegakkan di server.
        if (pilihan.required) {
            pilihan.required = false;
            isian.required = true;
        }

        var daftar = document.createElement('ul');
        daftar.className = 'cari-dropdown-daftar d-none';
        daftar.setAttribute('role', 'listbox');

        pilihan.classList.add('d-none');
        pilihan.setAttribute('tabindex', '-1');
        pilihan.setAttribute('aria-hidden', 'true');

        kotak.appendChild(isian);
        kotak.appendChild(daftar);
        pilihan.parentNode.insertBefore(kotak, pilihan.nextSibling);

        // Label halaman menunjuk ke id <select>; dipindah supaya mengklik
        // label menyorot kotak yang benar-benar bisa diisi.
        var label = wadah.querySelector('label[for="' + pilihan.id + '"]');
        if (label) {
            isian.id = pilihan.id + '_cari';
            label.setAttribute('for', isian.id);
        }

        var tersaring = opsi.slice();
        var sorot = -1;

        function gambar(kata) {
            var cari = kata.trim().toLowerCase();

            tersaring = cari === '' ? opsi.slice() : opsi.filter(function (o) {
                return o.label.toLowerCase().indexOf(cari) !== -1;
            });

            daftar.innerHTML = '';
            sorot = -1;

            if (tersaring.length === 0) {
                var kosong = document.createElement('li');
                kosong.className = 'cari-dropdown-kosong';
                kosong.textContent = 'Bank tidak ditemukan. Pilih "Bank lainnya" untuk menulis sendiri.';
                daftar.appendChild(kosong);
                return;
            }

            tersaring.forEach(function (o, i) {
                var baris = document.createElement('li');
                baris.textContent = o.label;
                baris.setAttribute('role', 'option');
                baris.dataset.indeks = i;

                // mousedown, bukan click: blur pada isian terjadi lebih dulu
                // daripada click, sehingga daftarnya sudah tertutup dan
                // pilihannya tidak pernah sampai terdaftar.
                baris.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    ambil(i);
                });

                baris.addEventListener('mousemove', function () { tandai(i); });

                daftar.appendChild(baris);
            });
        }

        function tandai(i) {
            Array.prototype.forEach.call(daftar.children, function (el, n) {
                el.classList.toggle('aktif', n === i);
            });

            sorot = i;

            if (daftar.children[i]) {
                daftar.children[i].scrollIntoView({ block: 'nearest' });
            }
        }

        function buka() {
            daftar.classList.remove('d-none');
            isian.setAttribute('aria-expanded', 'true');
        }

        function tutup() {
            daftar.classList.add('d-none');
            isian.setAttribute('aria-expanded', 'false');

            // Teks yang tidak merujuk bank mana pun dibersihkan, supaya isian
            // tidak menampilkan "bca ban" sementara tidak ada yang terpilih —
            // mahasiswa akan menyangka pilihannya sudah tersimpan.
            isian.value = pilihan.value
                ? (opsi.filter(function (o) { return o.nilai === pilihan.value; })[0] || {}).label || ''
                : '';
        }

        function ambil(i) {
            var o = tersaring[i];
            if (! o) return;

            pilihan.value = o.nilai;
            isian.value = o.label;

            // Disebar manual: menyetel .value lewat skrip tidak memicu event
            // change, dan isian "tulis nama bank" bergantung pada event itu.
            pilihan.dispatchEvent(new Event('change', { bubbles: true }));

            tutup();
        }

        isian.addEventListener('focus', function () { gambar(''); buka(); });
        isian.addEventListener('input', function () { gambar(isian.value); buka(); });
        isian.addEventListener('blur', function () { tutup(); });

        isian.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();

                if (daftar.classList.contains('d-none')) { gambar(isian.value); buka(); }
                if (tersaring.length === 0) return;

                var langkah = e.key === 'ArrowDown' ? 1 : -1;
                tandai((sorot + langkah + tersaring.length) % tersaring.length);
                return;
            }

            if (e.key === 'Enter') {
                if (sorot >= 0) {
                    // Hanya dicegah saat ada baris tersorot, supaya Enter tetap
                    // bisa mengirim formulir ketika daftarnya tidak terbuka.
                    e.preventDefault();
                    ambil(sorot);
                }
                return;
            }

            if (e.key === 'Escape') {
                tutup();
            }
        });

        // Nilai dari old() setelah validasi gagal ikut ditampilkan.
        if (pilihan.value) {
            isian.value = (opsi.filter(function (o) { return o.nilai === pilihan.value; })[0] || {}).label || '';
        }

        gambar('');
    });
});

// Membuka WhatsApp pada saat tombol e-wallet ditekan.
//
// Harus saat itu juga, bukan setelah pengajuannya tersimpan: peramban hanya
// mengizinkan jendela baru yang dibuka sebagai akibat langsung dari tindakan
// pengguna. Menunggu sampai halaman berpindah akan membuat jendelanya
// diblokir diam-diam, dan mahasiswa mengira tidak terjadi apa-apa.
//
// Karena itu tautannya sudah disiapkan untuk tiap e-wallet sejak halaman
// dirender, menempel pada pilihannya masing-masing.
document.addEventListener('DOMContentLoaded', function () {
    var tombol = document.getElementById('tombolAjukanEwallet');
    var penanda = document.getElementById('waDibuka');

    if (! tombol || ! penanda) return;

    tombol.addEventListener('click', function () {
        var terpilih = document.querySelector('input[name="penyedia"][type="radio"]:checked');

        if (! terpilih || ! terpilih.dataset.wa) return;

        var jendela = window.open(terpilih.dataset.wa, '_blank');

        // Diberi tahu ke server hanya kalau jendelanya benar-benar terbuka.
        // Kalau diblokir, pengajuannya tetap tersimpan dan halaman berikutnya
        // menampilkan tombol WhatsApp yang bisa ditekan manual — status
        // "sudah dibuka" tidak boleh dicatat untuk sesuatu yang tidak terjadi.
        if (jendela) {
            penanda.value = '1';
        }
    });
});

// Modal ditutup lebih dulu kalau isian banknya belum lengkap.
//
// Tanpa ini mahasiswa menemui jalan buntu yang tidak bisa ia pahami: peramban
// menolak mengirim formulir dan menyorot isian yang kosong, tetapi isian itu
// berada di belakang modal — jadi pesannya tidak terlihat dan tombolnya
// seolah-olah tidak berfungsi. Sering terjadi pada orang yang membuka modal
// dengan isian bank masih kosong karena hendak memakai jalur e-wallet, lalu
// salah menekan tombol.
document.addEventListener('DOMContentLoaded', function () {
    var tombol = document.getElementById('tombolAjukanBank');
    var formulir = document.getElementById('formCashback');
    var modalEl = document.getElementById('konfirmasiCashback');

    if (! tombol || ! formulir || ! modalEl) return;

    tombol.addEventListener('click', function (e) {
        // Lengkap: biarkan terkirim seperti biasa.
        if (formulir.checkValidity()) return;

        e.preventDefault();

        var modal = window.bootstrap && window.bootstrap.Modal.getInstance(modalEl);

        if (! modal) {
            formulir.reportValidity();
            return;
        }

        // Pesannya ditampilkan setelah modal benar-benar tertutup, bukan
        // bersamaan: kalau dipanggil sekarang, pesannya muncul di balik
        // lapisan modal yang masih memudar.
        modalEl.addEventListener('hidden.bs.modal', function sekali() {
            modalEl.removeEventListener('hidden.bs.modal', sekali);
            formulir.reportValidity();
        });

        modal.hide();
    });
});

// Isian "tulis nama bank" hanya ditampilkan saat "Bank lainnya" dipilih.
// Kewajibannya ditegakkan di server; di sini ia sekadar disembunyikan supaya
// formulirnya tidak menanyakan hal yang tidak relevan.
document.addEventListener('DOMContentLoaded', function () {
    var pilihan = document.getElementById('penyedia');
    var kotak = document.getElementById('kotakBankLain');
    var isian = document.getElementById('penyedia_lain');

    if (pilihan && kotak && isian) {
        pilihan.addEventListener('change', function () {
            var lainnya = pilihan.value === @json($bankLainnya);

            kotak.classList.toggle('d-none', ! lainnya);

            // Dikosongkan saat disembunyikan. Server memang hanya memakainya
            // ketika "Bank lainnya" dipilih, tetapi nilai yang tertinggal akan
            // muncul kembali kalau mahasiswa berganti pilihan lalu kembali ke
            // "Bank lainnya" — dan nama bank lama itu terbaca seperti pilihan
            // yang sengaja ia buat.
            if (! lainnya) {
                isian.value = '';
            } else {
                isian.focus();
            }
        });
    }
});

// Menyaring isian nomor agar hanya angka yang tersisa saat diketik maupun
// ditempel. Penyaring ini yang menolong mahasiswa yang menempel nomor dari
// aplikasi banknya, sebab server menolak pemisah dan tidak lagi
// membersihkannya sendiri. Aturan sebenarnya tetap di server, karena
// penyaring di sisi peramban selalu bisa dilewati.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-hanya-angka]').forEach(function (isian) {
        isian.addEventListener('input', function () {
            // Posisi kursor dijaga, kalau tidak ia melompat ke ujung setiap
            // kali ada karakter yang dibuang di tengah.
            var posisi = isian.selectionStart;
            var sebelum = isian.value;
            var sesudah = sebelum.replace(/[^0-9]/g, '');

            if (sebelum === sesudah) return;

            isian.value = sesudah;
            isian.setSelectionRange(posisi - (sebelum.length - sesudah.length), posisi - (sebelum.length - sesudah.length));
        });
    });
});
</script>
@endsection

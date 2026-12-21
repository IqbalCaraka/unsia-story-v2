@extends('layouts.admin')

@section('title', 'Cashback')
@section('page-title', 'Pengajuan Cashback')

@section('content')

{{-- Peringatan data polos. Hanya muncul kalau memang masih ada, dan hilang
     sendiri begitu semuanya terenkripsi — jadi ia tidak menjadi hiasan tetap
     yang lama-lama tidak dibaca siapa pun. --}}
@if ($dataPolos['total'] > 0)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="fas fa-unlock me-1"></i>
            <strong>Nomor rekening dan nama pemiliknya masih tersimpan tanpa enkripsi</strong>
            &mdash; {{ number_format($dataPolos['pengajuan'], 0, ',', '.') }} pengajuan
            dan {{ number_format($dataPolos['log'], 0, ',', '.') }} catatan log.
            <div class="small text-muted mt-1">
                Data baru otomatis terenkripsi. Yang lama perlu sekali tekan di sini.
                Nomornya tetap tampil asli di panel &mdash; yang berubah cuma bentuk
                simpanannya di basis data.
            </div>
        </div>

        <form action="{{ route('admin.cashback.enkripsi-data-lama', request()->only(['status', 'tahun_ajar_id', 'q'])) }}"
              method="POST"
              onsubmit="return confirm('Enkripsi {{ $dataPolos['total'] }} data cashback yang masih polos? Pastikan APP_KEY server sudah Anda salin ke tempat aman.')">
            @csrf
            <button type="submit" class="btn btn-sm btn-dark text-nowrap">
                <i class="fas fa-lock me-1"></i> Enkripsi sekarang
            </button>
        </form>
    </div>
@endif

{{-- Ringkasan.

     Dua kolom di ponsel, bukan satu: empat kartu bertumpuk menghabiskan
     seluruh layar sebelum daftar pengajuannya sempat terlihat, padahal
     daftar itulah yang dicari orang saat membuka halaman ini. --}}
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Menunggu verifikasi</div>
                <div class="fs-4 fw-bold">{{ $jumlah['menunggu'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Siap dibayar</div>
                <div class="fs-4 fw-bold">{{ $jumlah['diverifikasi'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Belum dibayar</div>
                <div class="fs-5 fw-bold text-warning">
                    Rp {{ number_format($totalTerutang, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Total sudah dibayar</div>
                <div class="fs-5 fw-bold text-success">
                    Rp {{ number_format($totalDibayar, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Perjalanan mahasiswa sampai mengajukan.

     Daftar di bawah hanya memperlihatkan yang sudah mengajukan. Yang tidak
     terjawab dari sana justru yang paling berguna: dari seluruh mahasiswa,
     berapa yang akunnya benar-benar dipakai, dan dari yang dipakai itu
     berapa yang belum mengajukan — merekalah yang masih bisa dikejar.

     Tiap persentase ditulis lengkap dengan pembaginya. Persentase tanpa
     pembagi adalah cara paling gampang membuat angka terbaca keliru:
     "40%" dari seluruh mahasiswa dan "40%" dari yang pernah masuk
     berarti dua hal yang sangat berbeda. --}}
@php
    $persen = fn ($bagian, $dari) => $dari > 0 ? round($bagian / $dari * 100) : 0;
@endphp

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <h6 class="fw-bold mb-0">
                <i class="fas fa-chart-simple me-2 text-muted"></i>Jangkauan &amp; Hasil
            </h6>
            <span class="text-muted small">
                {{ $periode
                    ? 'Periode ' . ($periodeList->firstWhere('id', (int) $periode)?->label ?? '—')
                    : 'Semua periode' }}
            </span>
        </div>

        <div class="row g-4">
            {{-- Sisi kiri: dari mahasiswa ke pengaju --}}
            <div class="col-12 col-lg-6">
                <div class="text-muted small text-uppercase fw-semibold mb-3"
                     style="letter-spacing:.04em;">Perjalanan mahasiswa</div>

                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="small">Total mahasiswa</span>
                    <span class="fw-bold">{{ number_format($corong['total_mahasiswa'], 0, ',', '.') }}</span>
                </div>
                <div class="progress mb-3" style="height:6px;">
                    <div class="progress-bar bg-secondary" style="width:100%"></div>
                </div>

                @php($pLogin = $persen($corong['pernah_login'], $corong['total_mahasiswa']))
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="small">Pernah masuk ke akunnya</span>
                    <span class="fw-bold">
                        {{ number_format($corong['pernah_login'], 0, ',', '.') }}
                        <span class="text-muted fw-normal">({{ $pLogin }}%)</span>
                    </span>
                </div>
                <div class="progress mb-1" style="height:6px;">
                    <div class="progress-bar bg-primary" style="width:{{ $pLogin }}%"></div>
                </div>
                <div class="text-muted mb-3" style="font-size:.75rem;">
                    dari {{ number_format($corong['total_mahasiswa'], 0, ',', '.') }} mahasiswa &middot;
                    {{ number_format($corong['belum_login'], 0, ',', '.') }} belum pernah masuk
                </div>

                @php($pAjukan = $persen($corong['login_dan_mengajukan'], $corong['pernah_login']))
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="small">Sudah masuk <strong>dan</strong> mengajukan</span>
                    <span class="fw-bold text-success">
                        {{ number_format($corong['login_dan_mengajukan'], 0, ',', '.') }}
                        <span class="text-muted fw-normal">({{ $pAjukan }}%)</span>
                    </span>
                </div>
                <div class="progress mb-1" style="height:6px;">
                    <div class="progress-bar bg-success" style="width:{{ $pAjukan }}%"></div>
                </div>
                <div class="text-muted mb-3" style="font-size:.75rem;">
                    dari {{ number_format($corong['pernah_login'], 0, ',', '.') }} yang pernah masuk
                </div>

                @php($pBelum = $persen($corong['login_belum_mengajukan'], $corong['pernah_login']))
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="small">Sudah masuk, <strong>belum</strong> mengajukan</span>
                    <span class="fw-bold text-warning">
                        {{ number_format($corong['login_belum_mengajukan'], 0, ',', '.') }}
                        <span class="text-muted fw-normal">({{ $pBelum }}%)</span>
                    </span>
                </div>
                <div class="progress mb-1" style="height:6px;">
                    <div class="progress-bar bg-warning" style="width:{{ $pBelum }}%"></div>
                </div>
                <div class="text-muted" style="font-size:.75rem;">
                    dari {{ number_format($corong['pernah_login'], 0, ',', '.') }} yang pernah masuk —
                    merekalah yang paling mungkin diajak mengajukan
                </div>
            </div>

            {{-- Sisi kanan: hasil dari pengajuan yang masuk --}}
            <div class="col-12 col-lg-6">
                <div class="text-muted small text-uppercase fw-semibold mb-3"
                     style="letter-spacing:.04em;">Hasil pengajuan</div>

                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="small">Pengajuan masuk</span>
                    <span class="fw-bold">{{ number_format($corong['pengajuan_total'], 0, ',', '.') }}</span>
                </div>
                <div class="text-muted mb-3" style="font-size:.75rem;">
                    dari {{ number_format($corong['mengajukan'], 0, ',', '.') }} mahasiswa —
                    satu orang bisa mengajukan lebih dari sekali
                </div>

                @foreach ([
                    ['Sudah dibayar', $corong['pengajuan_dibayar'], 'success'],
                    ['Siap dibayar', $corong['pengajuan_siap_bayar'], 'info'],
                    ['Menunggu diperiksa', $corong['pengajuan_menunggu'], 'secondary'],
                    ['Ditolak', $corong['pengajuan_ditolak'], 'danger'],
                ] as [$label, $nilai, $warna])
                    @php($p = $persen($nilai, $corong['pengajuan_total']))
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="small">{{ $label }}</span>
                        <span class="fw-bold text-{{ $warna }}">
                            {{ number_format($nilai, 0, ',', '.') }}
                            <span class="text-muted fw-normal">({{ $p }}%)</span>
                        </span>
                    </div>
                    <div class="progress mb-3" style="height:6px;">
                        <div class="progress-bar bg-{{ $warna }}" style="width:{{ $p }}%"></div>
                    </div>
                @endforeach

                <div class="text-muted" style="font-size:.75rem;">
                    Keempatnya dihitung dari {{ number_format($corong['pengajuan_total'], 0, ',', '.') }}
                    pengajuan yang masuk.
                </div>
            </div>
        </div>

        {{-- Hanya muncul kalau selisihnya benar-benar ada. Pengajuan hanya bisa
             dibuat dari dalam akun, jadi secara alur angka ini mustahil — kecuali
             untuk pengajuan dari sebelum penanda waktu masuk dipasang. Disebutkan
             supaya selisihnya tidak terbaca sebagai salah hitung. --}}
        @if ($corong['mengajukan_tanpa_tanda_login'] > 0)
            <div class="alert alert-light border mt-3 mb-0 small">
                <i class="fas fa-circle-info me-1 text-muted"></i>
                {{ number_format($corong['mengajukan_tanpa_tanda_login'], 0, ',', '.') }}
                mahasiswa sudah mengajukan tetapi tidak bertanda pernah masuk. Mereka masuk
                sebelum waktu login mulai dicatat, jadi penandanya kosong — bukan berarti
                pengajuannya tidak sah.
            </div>
        @endif

        <div class="text-muted mt-3" style="font-size:.75rem;">
            <i class="fas fa-circle-info me-1"></i>
            Angka di kartu ini mengikuti pilihan <strong>periode</strong>, tetapi tidak mengikuti
            kotak pencarian — angka menyeluruh tentang satu orang tidak ada artinya.
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <ul class="nav nav-pills nav-geser">
        @foreach (['menunggu' => 'Menunggu', 'diverifikasi' => 'Siap Dibayar', 'dibayar' => 'Dibayar', 'ditolak' => 'Ditolak'] as $nilai => $label)
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $status === $nilai ? 'active' : '' }}"
                   style="{{ $status === $nilai ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
                   href="{{ route('admin.cashback.index', array_filter([
                        'status' => $nilai,
                        'tahun_ajar_id' => $periode,
                        'q' => request('q'),
                   ])) }}">
                    {{ $label }}
                    @if ($jumlah[$nilai] > 0 && in_array($nilai, ['menunggu', 'diverifikasi'], true))
                        <span class="badge rounded-pill bg-danger ms-1">{{ $jumlah[$nilai] }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Lebar isiannya dipatok minimum, bukan tetap. Nilai tetap 190px dan
         200px dulu memaksa barisnya melebihi layar ponsel, dan seluruh halaman
         ikut bisa digeser mendatar. --}}
    <form method="GET" action="{{ route('admin.cashback.index') }}"
          class="d-flex flex-wrap gap-2 w-100" style="max-width: 420px;">
        <input type="hidden" name="status" value="{{ $status }}">

        <select class="form-select form-select-sm flex-grow-1" name="tahun_ajar_id"
                style="min-width: 150px;" onchange="this.form.submit()">
            <option value="">Semua periode</option>
            @foreach ($periodeList as $p)
                <option value="{{ $p->id }}" {{ (int) $periode === $p->id ? 'selected' : '' }}>
                    {{ $p->label }}
                </option>
            @endforeach
        </select>

        <div class="d-flex gap-2 flex-grow-1">
            <input type="text" class="form-control form-control-sm flex-grow-1" name="q"
                   value="{{ request('q') }}" placeholder="Cari nama atau NIM"
                   style="min-width: 120px;">

            <button type="submit" class="btn btn-sm btn-outline-secondary flex-shrink-0"
                    title="Terapkan filter">
                <i class="fas fa-search"></i>
            </button>

            @if ($periode || request('q'))
                <a href="{{ route('admin.cashback.index', ['status' => $status]) }}"
                   class="btn btn-sm btn-outline-secondary flex-shrink-0" title="Bersihkan filter">
                    <i class="fas fa-xmark"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Tautan ke jejak auditnya, dari halaman tempat keputusannya diambil.
     Penyaring periode ikut dibawa, supaya yang terbuka adalah riwayat periode
     yang sedang dilihat — bukan seluruh riwayat sejak awal. --}}
<p class="small mb-3">
    <a href="{{ route('admin.cashback.log', array_filter(['tahun_ajar_id' => $periode])) }}"
       class="text-decoration-none">
        <i class="fas fa-clipboard-list me-1"></i>Lihat log &amp; jejak audit cashback
    </a>
</p>

@if ($periode && $periodeList->firstWhere('id', (int) $periode))
    <p class="text-muted small mb-3">
        <i class="fas fa-filter me-1"></i>
        Angka ringkasan dan jumlah di tiap tab dihitung hanya untuk periode
        <strong>{{ $periodeList->firstWhere('id', (int) $periode)->label }}</strong>.
    </p>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            {{-- tabel-kartu: di layar sempit tiap baris menjadi satu kartu
                 bertumpuk. Sebelumnya tabelnya hanya digeser ke samping, dan
                 kolom Aksi — satu-satunya yang perlu disentuh — justru berada
                 di luar layar. --}}
            <table class="table table-hover align-middle mb-0 tabel-kartu">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Mahasiswa</th>
                        <th style="width: 150px;">Periode</th>
                        <th style="width: 120px;">Jumlah</th>
                        <th>Tujuan Transfer</th>
                        <th style="width: 170px;" class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuanList as $p)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $p->user->nama ?? $p->user->name }}</div>
                                <small class="text-muted">
                                    {{ $p->user->nim ?? '—' }} · {{ $p->user->prodi->nama_prodi ?? '—' }}
                                </small>
                                {{-- Formulirnya memang sudah ditutup untuk jalur ini,
                                     tetapi pengajuan lama bisa sudah masuk sebelum
                                     jalurnya dicatat — dan jalur masuk kerap baru diisi
                                     saat data lama dilengkapi. Tanpa penanda ini,
                                     pengajuan semacam itu terlihat biasa saja dan bisa
                                     terbayar. --}}
                                @if ($p->user->jalurTanpaCashback())
                                    <div class="mt-1">
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="fas fa-triangle-exclamation me-1"></i>Jalur {{ $p->user->jalur_masuk }} — tidak berhak cashback
                                        </span>
                                    </div>
                                @endif
                            </td>
                            {{-- Waktu pengajuan sebelumnya tidak ditampilkan sama
                                 sekali di sini, padahal itu yang menentukan mana yang
                                 harus dikerjakan lebih dulu. Sampai ke detik, sebab
                                 pengajuan yang masuk di hari yang sama tidak bisa
                                 diurutkan hanya dengan tanggal. --}}
                            <td class="small" data-label="Periode">
                                {{ $p->tahunAjar->label }}
                                <div class="text-muted" style="font-size: .8rem;">
                                    Diajukan {{ \App\Support\Waktu::lengkap($p->created_at) }}
                                </div>
                            </td>
                            <td class="fw-semibold" data-label="Jumlah">{{ $p->jumlah_rupiah }}</td>
                            <td class="small">
                                {{-- Jalurnya disebut, sebab ia menentukan ke mana
                                     uangnya dikirim: nomor rekening bank atau nomor
                                     telepon e-wallet. Angkanya sendiri mirip, jadi
                                     tanpa penanda ini keduanya mudah tertukar. --}}
                                <span class="badge {{ $p->isEwallet() ? 'bg-info-subtle text-info-emphasis' : 'bg-light text-dark border' }} me-1">
                                    {{ $p->metodeLabel() }}
                                </span>
                                <strong>{{ $p->penyedia }}</strong>
                                {{-- Nomornya diberi baris sendiri dan dicetak tebal:
                                     ini satu-satunya isi sel yang benar-benar disalin
                                     admin saat mentransfer. --}}
                                <div>{{ $p->nomorLabel() }} <strong>{{ $p->nomor }}</strong></div>
                                <div class="text-muted">a.n. {{ $p->atas_nama }}</div>

                                @if ($p->catatan)
                                    <div class="text-muted mt-1"><em>{{ $p->catatan }}</em></div>
                                @endif
                                @if ($p->catatan_admin)
                                    <div class="text-muted mt-1">
                                        <i class="fas fa-reply fa-flip-vertical me-1"></i>{{ $p->catatan_admin }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end pe-3 sel-aksi">
                                {{-- Satu tombol untuk menunggu maupun diverifikasi: keduanya
                                     dituntaskan lewat modal yang sama. Status "diverifikasi"
                                     hanya tersisa pada pengajuan lama. --}}
                                @if ($p->isMenunggu() || $p->isDiverifikasi())
                                    <button type="button" class="btn btn-sm btn-success"
                                            data-bs-toggle="modal" data-bs-target="#bayar{{ $p->id }}">
                                        <i class="fas fa-circle-check me-1"></i>Validasi
                                    </button>
                                    {{-- Di layar sempit tombol ini kehilangan konteks kalau
                                         hanya berisi ikon silang; teksnya disembunyikan dari
                                         tampilan tabel saja, lewat kelas d-lg-none. --}}
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#tolak{{ $p->id }}" title="Tolak">
                                        <i class="fas fa-times"></i><span class="ms-1 d-lg-none">Tolak</span>
                                    </button>
                                @elseif ($p->isDibayar())
                                    {{-- Membuka pratinjau, bukan mengunduh. Tombolnya dulu
                                         selalu mengunduh, sehingga admin yang hanya ingin
                                         memastikan bukti mana yang terlampir harus membuka
                                         folder unduhan — dan tiap pemeriksaan meninggalkan
                                         satu salinan lagi di sana. --}}
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                            data-bs-toggle="modal" data-bs-target="#lihatBukti{{ $p->id }}">
                                        <i class="fas fa-file-invoice-dollar me-1"></i>Bukti
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal" data-bs-target="#gantiBukti{{ $p->id }}"
                                            title="Ganti bukti pembayaran">
                                        <i class="fas fa-rotate"></i><span class="ms-1 d-lg-none">Ganti Bukti</span>
                                    </button>
                                    <div class="text-muted small mt-1 w-100">
                                        {{ \App\Support\Waktu::jam($p->dibayar_pada) }}
                                    </div>
                                @else
                                    <span class="badge bg-danger">Ditolak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="fas fa-receipt mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">Tidak ada pengajuan berstatus "{{ $status }}".</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($pengajuanList->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $pengajuanList->links() }}
    </div>
@endif

{{-- Modal validasi sekaligus unggah bukti pembayaran.
     Mencakup "menunggu" dan "diverifikasi": keduanya dituntaskan lewat modal
     yang sama sejak alurnya disederhanakan jadi satu langkah. --}}
@foreach ($pengajuanList->whereIn('status', ['menunggu', 'diverifikasi']) as $p)
    <div class="modal fade" id="bayar{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('admin.cashback.bayar', $p->id) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf

                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Validasi &amp; Bukti Pembayaran</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-light border small">
                        <div><strong>{{ $p->user->nama ?? $p->user->name }}</strong> · {{ $p->tahunAjar->label }}</div>
                        <div class="text-muted">Diajukan {{ \App\Support\Waktu::lengkap($p->created_at) }}</div>
                        {{-- Jalur dan jenis nomornya disebut tegas di sini, bukan hanya
                             di baris daftar: ini layar tempat transfernya benar-benar
                             dikerjakan, jadi tempat paling mahal untuk salah membaca
                             nomor rekening sebagai nomor telepon atau sebaliknya. --}}
                        <div class="mt-2">
                            Transfer <strong>{{ $p->jumlah_rupiah }}</strong>
                            lewat <strong>{{ $p->metodeLabel() }}</strong>:
                        </div>
                        <div>{{ $p->penyedia }} — {{ $p->nomorLabel() }}
                            <strong>{{ $p->nomor }}</strong></div>
                        <div class="text-muted">a.n. {{ $p->atas_nama }}</div>
                    </div>

                    <div class="mb-3">
                        <label for="bukti{{ $p->id }}" class="form-label fw-semibold">Bukti Transfer</label>
                        <input type="file" class="form-control" id="bukti{{ $p->id }}" name="bukti"
                               accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                        <div class="form-text">JPG, PNG, WebP, atau PDF. Maksimal 4 MB.</div>
                    </div>

                    <div class="mb-1">
                        <label for="catatanBayar{{ $p->id }}" class="form-label fw-semibold">
                            Catatan <span class="badge bg-light text-muted fw-normal">opsional</span>
                        </label>
                        <textarea class="form-control" id="catatanBayar{{ $p->id }}"
                                  name="catatan_admin" rows="2"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-1"></i>Tandai Sudah Dibayar
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Modal tolak --}}
@foreach ($pengajuanList->whereIn('status', ['menunggu', 'diverifikasi']) as $p)
    <div class="modal fade" id="tolak{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('admin.cashback.tolak', $p->id) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Tolak Pengajuan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <p class="small text-muted">
                        {{ $p->user->nama ?? $p->user->name }} · {{ $p->jumlah_rupiah }} · {{ $p->tahunAjar->label }}
                    </p>

                    <label for="catatanTolak{{ $p->id }}" class="form-label fw-semibold">Alasan Penolakan</label>
                    <textarea class="form-control" id="catatanTolak{{ $p->id }}" name="catatan_admin"
                              rows="3" required
                              placeholder="Alasan ini ditampilkan ke mahasiswa"></textarea>
                    <div class="form-text">Mahasiswa bisa mengajukan ulang untuk periode yang sama setelah ditolak.</div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- Modal pratinjau bukti.

     Gambar ditampilkan apa adanya; PDF lewat <object> yang punya penampil
     bawaan peramban. Kalau peramban tidak sanggup menampilkannya, isi
     cadangan di dalam <object> yang muncul, bukan halaman kosong. --}}
@foreach ($pengajuanList->where('status', 'dibayar')->where('bukti_path', '!=', null) as $p)
    <div class="modal fade" id="lihatBukti{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h6 class="modal-title fw-bold">Bukti Transfer</h6>
                        <small class="text-muted">
                            {{ $p->user->nama ?? $p->user->name }} · {{ $p->jumlah_rupiah }} ·
                            {{ \App\Support\Waktu::jam($p->dibayar_pada) }}
                        </small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body text-center bg-light">
                    @if ($p->buktiGambar())
                        <img src="{{ route('admin.cashback.bukti', $p->id) }}"
                             alt="Bukti transfer {{ $p->jumlah_rupiah }}"
                             class="img-fluid rounded" style="max-height: 70vh;">
                    @elseif ($p->buktiPdf())
                        <object data="{{ route('admin.cashback.bukti', $p->id) }}"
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

                <div class="modal-footer d-flex justify-content-between">
                    <small class="text-muted text-truncate">{{ $p->bukti_nama }}</small>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Tutup</button>
                        <a href="{{ route('admin.cashback.bukti', [$p->id, 'unduh' => 1]) }}"
                           class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-download me-1"></i>Unduh
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Modal ganti bukti.

     Salah unggah itu wajar terjadi, apalagi saat memvalidasi banyak pengajuan
     berturut-turut. Tanpa ini satu-satunya cara memperbaikinya adalah
     mengutak-atik basis data langsung. --}}
@foreach ($pengajuanList->where('status', 'dibayar') as $p)
    <div class="modal fade" id="gantiBukti{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('admin.cashback.bukti.ganti', $p->id) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf

                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Ganti Bukti Pembayaran</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-light border small">
                        <div><strong>{{ $p->user->nama ?? $p->user->name }}</strong> · {{ $p->jumlah_rupiah }}</div>
                        <div class="text-muted">Bukti sekarang: {{ $p->bukti_nama ?? '—' }}</div>
                    </div>

                    {{-- Statusnya tidak berubah: pembayarannya memang sudah terjadi,
                         yang keliru hanya berkas buktinya. --}}
                    <div class="alert alert-warning border-0 small d-flex gap-2">
                        <i class="fas fa-circle-exclamation mt-1"></i>
                        <div>
                            Berkas lama akan dihapus dan diganti. Status pembayaran tidak
                            berubah — yang diperbaiki hanya buktinya.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="buktiBaru{{ $p->id }}" class="form-label fw-semibold">Bukti Pengganti</label>
                        <input type="file" class="form-control" id="buktiBaru{{ $p->id }}" name="bukti"
                               accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                        <div class="form-text">JPG, PNG, WebP, atau PDF. Maksimal 4 MB.</div>
                    </div>

                    <div class="mb-1">
                        <label for="alasanGanti{{ $p->id }}" class="form-label fw-semibold">
                            Alasan Penggantian
                        </label>
                        <textarea class="form-control" id="alasanGanti{{ $p->id }}" name="alasan"
                                  rows="2" required
                                  placeholder="Contoh: berkas sebelumnya tertukar dengan pengajuan lain"></textarea>
                        {{-- Wajib: penggantian mengubah catatan pembayaran yang sudah
                             dianggap selesai, jadi alasannya harus tercatat di log —
                             kalau tidak, yang membacanya nanti hanya melihat berkasnya
                             berganti entah kenapa. --}}
                        <div class="form-text">Dicatat di riwayat pengajuan ini.</div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-rotate me-1"></i>Ganti Bukti
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@endsection

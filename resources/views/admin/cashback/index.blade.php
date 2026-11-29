@extends('layouts.admin')

@section('title', 'Cashback')
@section('page-title', 'Pengajuan Cashback')

@section('content')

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
                                {{-- Pengajuan e-wallet ditandai mencolok, bukan dengan
                                     lencana abu-abu seperti jalur bank: ia tidak punya
                                     nomor tujuan dan harus diurus lewat WhatsApp, jadi
                                     perbedaannya menentukan apa yang harus admin
                                     lakukan — bukan sekadar keterangan tambahan. --}}
                                <span class="badge {{ $p->isEwallet() ? 'bg-warning text-dark' : 'bg-light text-dark border' }} me-1">
                                    {{ $p->isEwallet() ? 'E-Wallet · urus manual' : 'Bank' }}
                                </span>
                                <strong>{{ $p->penyedia }}</strong>
                                @if ($p->nomor)
                                    {{ $p->nomor }}
                                @elseif ($p->isEwallet())
                                    <span class="text-muted">— nomor ditanyakan lewat WhatsApp</span>
                                @endif
                                <div class="text-muted">a.n. {{ $p->atas_nama }}</div>

                                {{-- Membedakan "menunggu dihubungi" dari "mahasiswanya
                                     belum menghubungi sama sekali". Keduanya terlihat
                                     sama di daftar ini, padahal yang pertama menunggu
                                     Anda dan yang kedua menunggu dia. --}}
                                @if ($p->isEwallet())
                                    <div class="mt-1">
                                        @if ($p->waSudahDibuka())
                                            <span class="badge bg-success-subtle text-success fw-normal">
                                                <i class="fab fa-whatsapp me-1"></i>Chat dibuka
                                                {{ \App\Support\Waktu::jam($p->wa_dibuka_pada) }}
                                            </span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger fw-normal">
                                                <i class="fab fa-whatsapp me-1"></i>Belum membuka chat
                                            </span>
                                        @endif
                                    </div>
                                @endif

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
                                    <a href="{{ route('admin.cashback.bukti', $p->id) }}"
                                       class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-file-invoice-dollar me-1"></i>Bukti
                                    </a>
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
                        <div class="mt-1">Transfer <strong>{{ $p->jumlah_rupiah }}</strong> ke:</div>
                        <div class="mt-1">{{ $p->tujuan }}</div>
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

@endsection

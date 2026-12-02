@extends('layouts.admin')

@section('title', 'Log Cashback')
@section('page-title', 'Log Cashback')

@section('content')

{{-- Ringkasan. Dua kolom di ponsel, seperti di panel pengajuan: kartu yang
     bertumpuk satu-satu menghabiskan layar sebelum daftarnya terlihat. --}}
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Peristiwa tercatat</div>
                <div class="fs-4 fw-bold">{{ number_format($totalSemua, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Dana keluar</div>
                <div class="fs-5 fw-bold text-success">
                    Rp {{ number_format($uangKeluar, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Pembayaran</div>
                <div class="fs-4 fw-bold">{{ $jumlah['dibayar'] ?? 0 }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Penolakan</div>
                <div class="fs-4 fw-bold">{{ $jumlah['ditolak'] ?? 0 }}</div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <ul class="nav nav-pills nav-geser">
        <li class="nav-item">
            <a class="nav-link py-1 px-3 {{ ! array_key_exists((string) $aksi, \App\Models\LogCashback::AKSI) ? 'active' : '' }}"
               style="{{ ! array_key_exists((string) $aksi, \App\Models\LogCashback::AKSI) ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
               href="{{ route('admin.cashback.log', array_filter([
                    'tahun_ajar_id' => $periode,
                    'q' => request('q'),
                    'dari' => request('dari'),
                    'sampai' => request('sampai'),
               ])) }}">
                Semua
            </a>
        </li>
        {{-- Daftarnya dari LogCashback::AKSI, bukan ditulis ulang di sini:
             peristiwa baru langsung muncul sebagai penyaring tanpa perlu
             menyentuh berkas ini. --}}
        @foreach (\App\Models\LogCashback::AKSI as $nilai => $label)
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $aksi === $nilai ? 'active' : '' }}"
                   style="{{ $aksi === $nilai ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
                   href="{{ route('admin.cashback.log', array_filter([
                        'aksi' => $nilai,
                        'tahun_ajar_id' => $periode,
                        'q' => request('q'),
                        'dari' => request('dari'),
                        'sampai' => request('sampai'),
                   ])) }}">
                    {{ \Illuminate\Support\Str::of($label)->before(' ') }}
                    <span class="badge rounded-pill bg-light text-dark ms-1">{{ $jumlah[$nilai] ?? 0 }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>

<form method="GET" action="{{ route('admin.cashback.log') }}"
      class="row g-2 mb-3 align-items-end">
    <input type="hidden" name="aksi" value="{{ $aksi }}">

    <div class="col-6 col-md-3">
        <label class="form-label small text-muted mb-1">Periode</label>
        <select class="form-select form-select-sm" name="tahun_ajar_id">
            <option value="">Semua periode</option>
            @foreach ($periodeList as $p)
                <option value="{{ $p->id }}" {{ (int) $periode === $p->id ? 'selected' : '' }}>
                    {{ $p->label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-6 col-md-2">
        <label class="form-label small text-muted mb-1">Dari tanggal</label>
        <input type="date" class="form-control form-control-sm" name="dari" value="{{ request('dari') }}">
    </div>

    <div class="col-6 col-md-2">
        <label class="form-label small text-muted mb-1">Sampai tanggal</label>
        <input type="date" class="form-control form-control-sm" name="sampai" value="{{ request('sampai') }}">
    </div>

    <div class="col-6 col-md-3">
        <label class="form-label small text-muted mb-1">Mahasiswa</label>
        <input type="text" class="form-control form-control-sm" name="q"
               value="{{ request('q') }}" placeholder="Nama atau NIM">
    </div>

    <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-dark flex-grow-1">
            <i class="fas fa-filter me-1"></i>Terapkan
        </button>
        @if ($periode || request('q') || request('dari') || request('sampai'))
            <a href="{{ route('admin.cashback.log', array_filter(['aksi' => $aksi])) }}"
               class="btn btn-sm btn-outline-secondary flex-shrink-0" title="Bersihkan filter">
                <i class="fas fa-xmark"></i>
            </a>
        @endif
    </div>
</form>

<p class="text-muted small mb-3">
    <i class="fas fa-circle-info me-1"></i>
    Angka ringkasan di atas dihitung dari penyaringan yang sedang dipakai, bukan dari
    seluruh data. <strong>Dana keluar</strong> dijumlah dari peristiwa pembayaran —
    bukan dari status pengajuan sekarang — sehingga pembayaran yang statusnya kemudian
    berubah tetap terhitung.
</p>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tabel-kartu">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 180px;">Waktu</th>
                        <th>Mahasiswa</th>
                        <th style="width: 190px;">Peristiwa</th>
                        <th style="width: 170px;">Oleh</th>
                        <th style="width: 120px;" class="text-end">Jumlah</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logList as $log)
                        <tr>
                            {{-- Sampai ke detik: peristiwa yang terjadi di hari
                                 yang sama tidak bisa diurutkan hanya dengan
                                 tanggal, dan urutan itulah yang menjawab apa
                                 yang terjadi lebih dulu. --}}
                            <td class="ps-3 small text-muted" data-label="Waktu">
                                {{ \App\Support\Waktu::lengkap($log->created_at) }}
                            </td>

                            <td data-label="Mahasiswa">
                                @if ($log->pengajuan?->user)
                                    <div class="fw-semibold">{{ $log->pengajuan->user->nama_lengkap }}</div>
                                    <small class="text-muted">
                                        {{ $log->pengajuan->user->nim ?: '—' }} ·
                                        {{ $log->pengajuan->tahunAjar?->label ?? '—' }}
                                    </small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td data-label="Peristiwa">
                                @php
                                    $warna = match ($log->aksi) {
                                        'dibayar' => 'success',
                                        'diverifikasi' => 'info',
                                        'ditolak' => 'danger',
                                        'dibatalkan' => 'secondary',
                                        'bukti_diganti' => 'warning',
                                        default => 'light',
                                    };
                                @endphp
                                <span class="badge bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis border border-{{ $warna }}-subtle">
                                    {{ $log->aksiLabel() }}
                                </span>
                                {{-- Perpindahan statusnya disebut apa adanya.
                                     Label aksi saja tidak cukup untuk audit:
                                     "Dibayar admin" tidak memberi tahu apakah
                                     pengajuannya sempat diverifikasi lebih
                                     dulu atau dibayar langsung. --}}
                                @if ($log->status_lama)
                                    <div class="text-muted" style="font-size: .78rem;">
                                        {{ $log->status_lama }} &rarr; {{ $log->status_baru }}
                                    </div>
                                @endif
                            </td>

                            <td class="small" data-label="Oleh">
                                {{ $log->pelakuNama() }}
                                @if ($log->pelaku)
                                    <div class="text-muted" style="font-size: .78rem;">
                                        {{ $log->pelaku->roleLabel() }}
                                    </div>
                                @endif
                            </td>

                            {{-- Nominalnya hanya dicantumkan pada peristiwa yang
                                 benar-benar memindahkan uang. Mencantumkannya
                                 di semua baris membuat pengajuan yang ditolak
                                 terbaca seolah uangnya ikut keluar. --}}
                            <td class="text-end fw-semibold" data-label="Jumlah">
                                @if ($log->uangKeluar())
                                    <span class="text-success">{{ $log->pengajuan?->jumlah_rupiah ?? '—' }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td class="small text-muted" data-label="Keterangan">
                                {{ $log->catatan ?: '—' }}

                                @if ($log->buktiAda())
                                    <div class="mt-1">
                                        <a href="{{ route('admin.cashback.log.bukti', $log->id) }}"
                                           target="_blank" rel="noopener"
                                           class="btn btn-sm btn-outline-secondary py-0 px-2">
                                            <i class="fas fa-receipt me-1"></i>Bukti
                                        </a>
                                    </div>
                                @elseif ($log->bukti_nama)
                                    {{-- Kolomnya terisi tetapi berkasnya tidak
                                         ada. Disebutkan, bukan disembunyikan:
                                         bukti yang hilang adalah temuan audit,
                                         bukan hal yang boleh lewat tanpa
                                         catatan. --}}
                                    <div class="mt-1 text-danger">
                                        <i class="fas fa-triangle-exclamation me-1"></i>
                                        Berkas "{{ $log->bukti_nama }}" tidak ditemukan di penyimpanan.
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-clipboard-list fa-2x mb-2 d-block opacity-25"></i>
                                Belum ada peristiwa yang cocok dengan penyaringan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($logList->hasPages())
    <div class="mt-3">
        {{ $logList->links() }}
    </div>
@endif

@endsection

@extends('layouts.admin')

@section('title', 'Log Email')
@section('page-title', 'Log Email')

@section('content')

{{-- Ringkasan. Dua kolom di ponsel, seperti panel log lainnya: kartu yang
     bertumpuk satu-satu menghabiskan layar sebelum daftarnya terlihat. --}}
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Permintaan tercatat</div>
                <div class="fs-4 fw-bold">{{ number_format($totalSemua, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Terkirim</div>
                <div class="fs-4 fw-bold text-success">
                    {{ $jumlah[\App\Models\LogEmail::STATUS_TERKIRIM] ?? 0 }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Gagal</div>
                <div class="fs-4 fw-bold text-danger">
                    {{ $jumlah[\App\Models\LogEmail::STATUS_GAGAL] ?? 0 }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Dilewati</div>
                <div class="fs-4 fw-bold text-secondary">
                    {{ $jumlah[\App\Models\LogEmail::STATUS_DILEWATI] ?? 0 }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <ul class="nav nav-pills nav-geser">
        @php($adaStatus = array_key_exists((string) $status, \App\Models\LogEmail::STATUS))
        <li class="nav-item">
            <a class="nav-link py-1 px-3 {{ ! $adaStatus ? 'active' : '' }}"
               style="{{ ! $adaStatus ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
               href="{{ route('admin.log-email.index', array_filter([
                    'q' => request('q'),
                    'dari' => request('dari'),
                    'sampai' => request('sampai'),
               ])) }}">
                Semua
            </a>
        </li>
        {{-- Daftarnya dari LogEmail::STATUS, bukan ditulis ulang di sini:
             status baru langsung muncul sebagai penyaring tanpa menyentuh
             berkas ini. --}}
        @foreach (\App\Models\LogEmail::STATUS as $nilai => $label)
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $status === $nilai ? 'active' : '' }}"
                   style="{{ $status === $nilai ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
                   href="{{ route('admin.log-email.index', array_filter([
                        'status' => $nilai,
                        'q' => request('q'),
                        'dari' => request('dari'),
                        'sampai' => request('sampai'),
                   ])) }}">
                    {{ $label }}
                    <span class="badge rounded-pill bg-light text-dark ms-1">{{ $jumlah[$nilai] ?? 0 }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>

<form method="GET" action="{{ route('admin.log-email.index') }}"
      class="row g-2 mb-3 align-items-end">
    <input type="hidden" name="status" value="{{ $status }}">

    <div class="col-12 col-md-4">
        <label class="form-label small text-muted mb-1">Cari</label>
        <input type="text" class="form-control form-control-sm" name="q"
               value="{{ request('q') }}" placeholder="Alamat email, nama, atau NIM">
    </div>

    <div class="col-6 col-md-3">
        <label class="form-label small text-muted mb-1">Dari tanggal</label>
        <input type="date" class="form-control form-control-sm" name="dari" value="{{ request('dari') }}">
    </div>

    <div class="col-6 col-md-3">
        <label class="form-label small text-muted mb-1">Sampai tanggal</label>
        <input type="date" class="form-control form-control-sm" name="sampai" value="{{ request('sampai') }}">
    </div>

    <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-dark flex-grow-1">
            <i class="fas fa-filter me-1"></i>Terapkan
        </button>
        @if (request('q') || request('dari') || request('sampai'))
            <a href="{{ route('admin.log-email.index', array_filter(['status' => $status])) }}"
               class="btn btn-sm btn-outline-secondary flex-shrink-0" title="Bersihkan filter">
                <i class="fas fa-xmark"></i>
            </a>
        @endif
    </div>
</form>

<p class="text-muted small mb-3">
    <i class="fas fa-circle-info me-1"></i>
    Yang dicatat di sini adalah <strong>permintaannya</strong>, bukan hanya pengirimannya.
    <strong>Dilewati</strong> berarti permintaannya masuk tetapi memang tidak dilayani —
    alasannya ada di kolom keterangan. Angka ringkasan di atas mengikuti penyaringan yang
    sedang dipakai, bukan seluruh data.
</p>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tabel-kartu">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 180px;">Waktu</th>
                        <th>Tujuan</th>
                        <th style="width: 190px;">Jenis</th>
                        <th style="width: 120px;">Status</th>
                        <th>Keterangan</th>
                        <th style="width: 130px;">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logList as $log)
                        <tr>
                            {{-- Sampai ke detik: permintaan yang terjadi di hari
                                 yang sama tidak bisa diurutkan hanya dengan
                                 tanggal, dan urutan itulah yang menjawab apa
                                 yang terjadi lebih dulu. --}}
                            <td class="ps-3 small text-muted" data-label="Waktu">
                                {{ \App\Support\Waktu::lengkap($log->created_at) }}
                            </td>

                            <td data-label="Tujuan">
                                <div class="fw-semibold" style="word-break: break-all;">
                                    {{ $log->tujuan }}
                                </div>
                                {{-- Nama pemiliknya hanya ada kalau alamatnya
                                     terdaftar. Yang tidak terdaftar sengaja
                                     dibiarkan kosong, bukan diisi tanda tanya:
                                     justru kekosongan itu yang menjelaskan
                                     kenapa emailnya tidak pernah dikirim. --}}
                                @if ($log->user)
                                    <small class="text-muted">
                                        {{ $log->user->nama_lengkap ?? $log->user->name }}
                                        @if ($log->user->nim)
                                            &middot; {{ $log->user->nim }}
                                        @endif
                                    </small>
                                @endif
                            </td>

                            <td class="small" data-label="Jenis">{{ $log->jenisLabel() }}</td>

                            <td data-label="Status">
                                @php($warna = match ($log->status) {
                                    \App\Models\LogEmail::STATUS_TERKIRIM => 'success',
                                    \App\Models\LogEmail::STATUS_GAGAL => 'danger',
                                    default => 'secondary',
                                })
                                <span class="badge bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis">
                                    {{ $log->statusLabel() }}
                                </span>
                            </td>

                            <td class="small text-muted" data-label="Keterangan">
                                {{ $log->keterangan ?: '—' }}
                            </td>

                            <td class="small text-muted" data-label="IP">{{ $log->ip ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-envelope-open-text fa-2x mb-2 d-block opacity-25"></i>
                                Belum ada permintaan email yang cocok dengan penyaringan ini.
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

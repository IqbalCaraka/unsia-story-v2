@extends('layouts.admin')

@section('title', 'Performa Downline')
@section('page-title', 'Performa Downline')

@section('content')

<p class="text-muted">
    Berapa calon mahasiswa yang didata tiap mitra, dan berapa yang benar-benar jadi mendaftar.
</p>

{{-- Ringkasan seluruh program, tidak terpengaruh saringan di bawah --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Downline aktif</div>
                <div class="fs-3 fw-bold">{{ $totalDownlineAktif }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Total calon didata</div>
                <div class="fs-3 fw-bold">{{ number_format($totalCalon, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Jadi mendaftar</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($totalBerhasil, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Saringan --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.downline.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold mb-1">Cari</label>
                <input type="text" class="form-control form-control-sm" id="q" name="q"
                       value="{{ request('q') }}" placeholder="nama, email, atau kode downline">
            </div>
            <div class="col-md-3">
                <label for="skema_id" class="form-label small fw-semibold mb-1">Skema</label>
                <select class="form-select form-select-sm" id="skema_id" name="skema_id">
                    <option value="">Semua skema</option>
                    @foreach ($skemaList as $skema)
                        <option value="{{ $skema->id }}" {{ (string) request('skema_id') === (string) $skema->id ? 'selected' : '' }}>
                            {{ $skema->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="tidak_aktif" {{ request('status') === 'tidak_aktif' ? 'selected' : '' }}>Tidak Aktif</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-sm btn-gold">
                    <i class="fas fa-filter me-1"></i>Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tabel-kartu">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Downline</th>
                        <th style="width: 150px;">Skema</th>
                        <th style="width: 90px;" class="text-end">Didata</th>
                        <th style="width: 90px;" class="text-end">Mendaftar</th>
                        <th style="width: 140px;" class="text-end">Potensi</th>
                        <th style="width: 150px;" class="text-end">Terkonfirmasi</th>
                        <th style="width: 110px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($downlines as $index => $dl)
                        @php
                            $tarif = $dl->tarif();
                            $potensi = $tarif * $dl->jumlah_calon;
                            $terkonfirmasi = $tarif * $dl->jumlah_berhasil;
                        @endphp
                        <tr class="{{ $dl->aktif() ? '' : 'table-light' }}">
                            <td class="ps-3 text-muted d-none d-lg-table-cell">{{ $index + 1 }}</td>
                            <td>
                                <div class="fw-semibold">
                                    {{ $dl->user->nama ?? $dl->user->name }}
                                    {{-- Mahasiswa yang merangkap ditandai: perlakuannya
                                         berbeda, dan tanpa penanda ia tak bisa dibedakan
                                         dari mitra biasa di daftar ini. --}}
                                    @if ($dl->user->isMahasiswa())
                                        <span class="badge bg-info text-dark fw-normal">Mahasiswa</span>
                                    @endif
                                </div>
                                <small class="text-muted">
                                    {{ $dl->kode_downline }}
                                    @if ($dl->user->email)
                                        &middot; {{ $dl->user->email }}
                                    @endif
                                </small>

                                {{-- Akun sosial media mitra, bisa diklik langsung.
                                     rel="noopener noreferrer" karena tautannya menuju
                                     alamat yang diketik orang lain. --}}
                                @if ($dl->socialMedia->isNotEmpty())
                                    <div class="mt-1 d-flex flex-wrap gap-2">
                                        @foreach ($dl->socialMedia as $sosmed)
                                            <a href="{{ $sosmed->url() }}"
                                               target="_blank" rel="noopener noreferrer"
                                               class="text-decoration-none small text-muted"
                                               title="{{ $sosmed->label() }}: {{ $sosmed->akun }}">
                                                <i class="{{ $sosmed->ikon() }}"></i>
                                                {{ $sosmed->akun }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td data-label="Skema">
                                @if ($dl->skema)
                                    {{ $dl->skema->nama }}
                                    <div class="text-muted small">{{ $dl->skema->pendapatanRupiah() }}/mhs</div>
                                @else
                                    {{-- Tanpa skema berarti tarifnya nol, dan itu hampir selalu
                                         kelalaian, bukan keputusan. Ditandai supaya terlihat. --}}
                                    <span class="badge bg-warning text-dark">Belum berskema</span>
                                @endif
                            </td>
                            <td data-label="Didata" class="text-end fw-semibold">{{ $dl->jumlah_calon }}</td>
                            <td data-label="Mendaftar" class="text-end fw-semibold text-success">
                                {{ $dl->jumlah_berhasil }}
                            </td>
                            <td data-label="Potensi" class="text-end">
                                Rp {{ number_format($potensi, 0, ',', '.') }}
                            </td>
                            <td data-label="Terkonfirmasi" class="text-end fw-semibold">
                                Rp {{ number_format($terkonfirmasi, 0, ',', '.') }}
                            </td>
                            <td data-label="Status">
                                <span class="badge {{ $dl->aktif() ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $dl->statusLabel() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-people-arrows mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">Belum ada downline yang cocok.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<p class="text-muted small mt-3">
    <strong>Potensi</strong> dihitung dari seluruh calon yang didata.
    <strong>Terkonfirmasi</strong> hanya dari yang berstatus Mendaftar.
    Keduanya memakai nominal skema yang berlaku saat ini — kalau nominal skemanya diubah,
    angka di sini ikut berubah, termasuk untuk calon yang sudah lama didata.
</p>

@endsection

@extends('layouts.admin')

@section('title', 'Calon Mahasiswa Downline')
@section('page-title', 'Calon Mahasiswa dari Downline')

@section('content')

<p class="text-muted">
    Seluruh calon mahasiswa yang didata para downline. Mengubah datanya adalah wewenang
    downline yang mendatanya, jadi halaman ini hanya menampilkan.
</p>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.downline.calon') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="q" class="form-label small fw-semibold mb-1">Cari</label>
                <input type="text" class="form-control form-control-sm" id="q" name="q"
                       value="{{ request('q') }}" placeholder="nama, HP, email, kode">
            </div>
            <div class="col-md-3">
                <label for="downline_id" class="form-label small fw-semibold mb-1">Downline</label>
                <select class="form-select form-select-sm" id="downline_id" name="downline_id">
                    <option value="">Semua downline</option>
                    @foreach ($downlineList as $dl)
                        <option value="{{ $dl->id }}" {{ (string) request('downline_id') === (string) $dl->id ? 'selected' : '' }}>
                            {{ $dl->user->nama ?? $dl->user->name }} ({{ $dl->kode_downline }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">Semua</option>
                    @foreach (\App\Models\CalonMahasiswa::STATUS as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>
                            {{ ucfirst($s) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="prodi_id" class="form-label small fw-semibold mb-1">Prodi</label>
                <select class="form-select form-select-sm" id="prodi_id" name="prodi_id">
                    <option value="">Semua prodi</option>
                    @foreach ($prodiList as $prodi)
                        <option value="{{ $prodi->id }}" {{ (string) request('prodi_id') === (string) $prodi->id ? 'selected' : '' }}>
                            {{ $prodi->nama_prodi }}
                        </option>
                    @endforeach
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
                        <th>Calon</th>
                        <th style="width: 180px;">Kontak</th>
                        <th style="width: 170px;">Prodi Tujuan</th>
                        <th style="width: 190px;">Didata Oleh</th>
                        <th style="width: 110px;">Status</th>
                        <th style="width: 130px;">Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($calon as $index => $c)
                        <tr>
                            <td class="ps-3 text-muted d-none d-lg-table-cell">{{ $calon->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-semibold">{{ $c->nama }}</div>
                                @if ($c->catatan)
                                    <small class="text-muted">{{ $c->catatan }}</small>
                                @endif
                            </td>
                            <td data-label="Kontak">
                                @if ($c->tautanWa())
                                    <a href="{{ $c->tautanWa() }}" target="_blank" rel="noopener noreferrer"
                                       class="text-decoration-none">
                                        <i class="fab fa-whatsapp text-success me-1"></i>{{ $c->no_hp }}
                                    </a>
                                @else
                                    {{ $c->no_hp }}
                                @endif
                                @if ($c->email)
                                    <div class="small">
                                        <a href="mailto:{{ $c->email }}" class="text-decoration-none text-muted">
                                            <i class="fas fa-envelope me-1"></i>{{ $c->email }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td data-label="Prodi tujuan" class="text-muted">
                                {{ $c->prodi->nama_prodi ?? '—' }}
                            </td>
                            <td data-label="Didata oleh">
                                <div>{{ $c->downline->user->nama ?? $c->downline->user->name }}</div>
                                {{-- Kode yang disalin saat pendataan, bukan kode downline
                                     sekarang: itulah kode yang benar-benar dibagikan ke orang ini. --}}
                                <small class="text-muted">{{ $c->kode_downline }}</small>
                            </td>
                            <td data-label="Status">
                                <span class="badge bg-{{ $c->statusWarna() }}">{{ $c->statusLabel() }}</span>
                            </td>
                            <td data-label="Tanggal" class="text-muted small">
                                {{ \App\Support\Waktu::lengkap($c->created_at) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-user-plus mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">Belum ada calon mahasiswa yang didata.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($calon->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $calon->links() }}
    </div>
@endif

@endsection

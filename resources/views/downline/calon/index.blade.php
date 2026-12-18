@extends('layouts.admin')

@section('title', 'Calon Mahasiswa Saya')
@section('page-title', 'Calon Mahasiswa Saya')

@section('content')

<p class="text-muted">
    Data calon mahasiswa yang sedang Anda dampingi. Kode Anda:
    <span class="fw-bold">{{ $downline->kode_downline }}</span>
</p>

{{-- Ringkasan pendapatan --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Calon didata</div>
                <div class="fs-3 fw-bold">{{ $jumlahSemua }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Jadi mendaftar</div>
                <div class="fs-3 fw-bold text-success">{{ $jumlahBerhasil }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Potensi pendapatan</div>
                <div class="fs-4 fw-bold">Rp {{ number_format($potensi, 0, ',', '.') }}</div>
                <div class="text-muted small">
                    @if ($downline->skema)
                        {{ $downline->skema->pendapatanRupiah() }} &times; {{ $jumlahSemua }} calon
                    @else
                        belum berskema
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small text-uppercase">Sudah terkonfirmasi</div>
                <div class="fs-4 fw-bold text-success">Rp {{ number_format($terkonfirmasi, 0, ',', '.') }}</div>
                <div class="text-muted small">dari {{ $jumlahBerhasil }} yang mendaftar</div>
            </div>
        </div>
    </div>
</div>

@if (! $downline->skema)
    {{-- Tanpa skema, tarifnya nol dan seluruh angka di atas jadi Rp0. Lebih
         baik dikatakan terus terang daripada membiarkan orang menyimpulkan
         bahwa kerjanya memang tidak bernilai. --}}
    <div class="alert alert-warning">
        <i class="fas fa-triangle-exclamation me-1"></i>
        Akun Anda belum ditetapkan pada skema mana pun, jadi pendapatannya masih terhitung Rp0.
        Hubungi pengelola untuk menetapkannya. Data calon yang Anda masukkan tetap tersimpan
        dan akan terhitung begitu skemanya ditetapkan.
    </div>
@endif

<div class="row g-3">
    {{-- Form tambah --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="fas fa-user-plus me-2"></i>Data Calon Baru</h6>

                <form action="{{ route('downline.calon.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control @error('nama') is-invalid @enderror"
                               id="nama" name="nama" value="{{ old('nama') }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="no_hp" class="form-label fw-semibold">
                            Nomor HP <span class="text-danger">*</span>
                        </label>
                        {{-- type="tel" memunculkan papan tuts angka di ponsel, dan
                             data-hanya-angka menyaring huruf sejak diketik - ditangani
                             partials/penyaring-angka.blade.php lewat layout. --}}
                        <input type="tel" inputmode="numeric"
                               class="form-control @error('no_hp') is-invalid @enderror"
                               id="no_hp" name="no_hp" value="{{ old('no_hp') }}"
                               placeholder="0812 3456 7890" required data-hanya-angka>
                        @error('no_hp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">
                            Email <span class="text-muted fw-normal">(opsional)</span>
                        </label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="email" name="email" value="{{ old('email') }}">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="prodi_id" class="form-label fw-semibold">
                            Prodi Tujuan <span class="text-muted fw-normal">(opsional)</span>
                        </label>
                        <select class="form-select @error('prodi_id') is-invalid @enderror"
                                id="prodi_id" name="prodi_id">
                            <option value="">— belum ditentukan —</option>
                            @foreach ($prodiList as $prodi)
                                <option value="{{ $prodi->id }}" {{ (string) old('prodi_id') === (string) $prodi->id ? 'selected' : '' }}>
                                    {{ $prodi->nama_prodi }}
                                </option>
                            @endforeach
                        </select>
                        @error('prodi_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label fw-semibold">
                            Catatan <span class="text-muted fw-normal">(opsional)</span>
                        </label>
                        <textarea class="form-control" id="catatan" name="catatan" rows="2"
                                  placeholder="Misal: minta dihubungi malam">{{ old('catatan') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-gold w-100">
                        <i class="fas fa-save me-2"></i>Simpan
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Daftar --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('downline.calon.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label for="q" class="form-label small fw-semibold mb-1">Cari</label>
                        <input type="text" class="form-control form-control-sm" id="q" name="q"
                               value="{{ request('q') }}" placeholder="nama, HP, atau email">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label small fw-semibold mb-1">Status</label>
                        <select class="form-select form-select-sm" id="status" name="status">
                            <option value="">Semua status</option>
                            @foreach (\App\Models\CalonMahasiswa::STATUS as $s)
                                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>
                                    {{ ucfirst($s) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-sm btn-gold">
                            <i class="fas fa-filter me-1"></i>Cari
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
                                <th>Nama</th>
                                <th style="width: 170px;">Kontak</th>
                                <th style="width: 150px;">Prodi Tujuan</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 110px;" class="text-end pe-3">Aksi</th>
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
                                            <div class="small text-muted">{{ $c->email }}</div>
                                        @endif
                                    </td>
                                    <td data-label="Prodi tujuan" class="text-muted">
                                        {{ $c->prodi->nama_prodi ?? '—' }}
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge bg-{{ $c->statusWarna() }}">{{ $c->statusLabel() }}</span>
                                    </td>
                                    <td class="text-end pe-3 sel-aksi">
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                                data-bs-toggle="modal" data-bs-target="#editCalon{{ $c->id }}"
                                                title="Ubah">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="{{ route('downline.calon.destroy', $c->id) }}" method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Hapus data {{ $c->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-user-plus mb-2" style="font-size: 2rem;"></i>
                                        <p class="mb-0">Belum ada calon. Tambahkan lewat form di samping.</p>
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
    </div>
</div>

{{-- Modal ubah, satu per calon --}}
@foreach ($calon as $c)
    <div class="modal fade" id="editCalon{{ $c->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('downline.calon.update', $c->id) }}" method="POST" class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Ubah Data Calon</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="nama-{{ $c->id }}">Nama Lengkap</label>
                        <input type="text" class="form-control" id="nama-{{ $c->id }}"
                               name="nama" value="{{ $c->nama }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="hp-{{ $c->id }}">Nomor HP</label>
                        <input type="tel" inputmode="numeric" class="form-control" id="hp-{{ $c->id }}"
                               name="no_hp" value="{{ $c->no_hp }}" required data-hanya-angka>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="email-{{ $c->id }}">Email</label>
                        <input type="email" class="form-control" id="email-{{ $c->id }}"
                               name="email" value="{{ $c->email }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="prodi-{{ $c->id }}">Prodi Tujuan</label>
                        <select class="form-select" id="prodi-{{ $c->id }}" name="prodi_id">
                            <option value="">— belum ditentukan —</option>
                            @foreach ($prodiList as $prodi)
                                <option value="{{ $prodi->id }}" {{ (string) $c->prodi_id === (string) $prodi->id ? 'selected' : '' }}>
                                    {{ $prodi->nama_prodi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="status-{{ $c->id }}">Status</label>
                        <select class="form-select" id="status-{{ $c->id }}" name="status">
                            @foreach (\App\Models\CalonMahasiswa::STATUS as $s)
                                <option value="{{ $s }}" {{ $c->status === $s ? 'selected' : '' }}>
                                    {{ ucfirst($s) }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            Pilih <strong>Mendaftar</strong> hanya kalau orangnya benar-benar sudah
                            mendaftar ke UNSIA. Status itulah yang dihitung sebagai pendapatan
                            terkonfirmasi.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="catatan-{{ $c->id }}">Catatan</label>
                        <textarea class="form-control" id="catatan-{{ $c->id }}"
                                  name="catatan" rows="2">{{ $c->catatan }}</textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@endsection

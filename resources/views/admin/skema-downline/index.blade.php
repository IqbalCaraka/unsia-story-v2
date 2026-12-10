@extends('layouts.admin')

@section('title', 'Skema Downline')
@section('page-title', 'Skema Downline')

@section('content')

<p class="text-muted">
    Jenis kemitraan downline beserta besar pendapatan per mahasiswa yang ia bawa.
</p>

<div class="row g-3">
    {{-- Form tambah --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="fas fa-plus me-2"></i>Tambah Skema</h6>

                <form action="{{ route('admin.skema-downline.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Skema</label>
                        <input type="text" class="form-control @error('nama') is-invalid @enderror"
                               id="nama" name="nama" value="{{ old('nama') }}"
                               placeholder="Reguler" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="uang_pendapatan" class="form-label fw-semibold">
                            Uang Pendapatan
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" min="0" step="1000"
                                   class="form-control @error('uang_pendapatan') is-invalid @enderror"
                                   id="uang_pendapatan" name="uang_pendapatan"
                                   value="{{ old('uang_pendapatan', 50000) }}" required>
                            @error('uang_pendapatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text">Untuk setiap satu mahasiswa yang dibawa.</div>
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi" class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control @error('deskripsi') is-invalid @enderror"
                                  id="deskripsi" name="deskripsi" rows="3"
                                  placeholder="Siapa yang cocok masuk skema ini, dan apa syaratnya.">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1"
                               id="aktif" name="aktif" {{ old('aktif', true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="aktif">Aktif</label>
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
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 tabel-kartu">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 50px;">#</th>
                                <th>Skema</th>
                                <th style="width: 150px;">Per Mahasiswa</th>
                                <th style="width: 100px;">Dipakai</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 110px;" class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($skemaList as $index => $skema)
                                <tr class="{{ $skema->aktif ? '' : 'table-light' }}">
                                    <td class="ps-3 text-muted d-none d-lg-table-cell">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $skema->nama }}</div>
                                        @if ($skema->deskripsi)
                                            <small class="text-muted">{{ $skema->deskripsi }}</small>
                                        @endif
                                    </td>
                                    <td data-label="Per mahasiswa" class="fw-semibold">
                                        {{ $skema->pendapatanRupiah() }}
                                    </td>
                                    <td data-label="Dipakai" class="text-muted">
                                        {{ $skema->downlines_count }} downline
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge {{ $skema->aktif ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $skema->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-3 sel-aksi">
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                                data-bs-toggle="modal" data-bs-target="#editSkema{{ $skema->id }}"
                                                title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        {{-- Skema yang masih dipakai tidak bisa dihapus; tombolnya
                                             dimatikan supaya tidak menjanjikan hal yang akan ditolak. --}}
                                        @if ($skema->downlines_count > 0)
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                    title="Masih dipakai {{ $skema->downlines_count }} downline — nonaktifkan saja">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('admin.skema-downline.destroy', $skema->id) }}"
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Hapus skema {{ $skema->nama }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-layer-group mb-2" style="font-size: 2rem;"></i>
                                        <p class="mb-0">Belum ada skema. Tambahkan lewat form di samping.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal edit, satu per skema --}}
@foreach ($skemaList as $skema)
    <div class="modal fade" id="editSkema{{ $skema->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('admin.skema-downline.update', $skema->id) }}" method="POST"
                  class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Edit Skema</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="nama-{{ $skema->id }}">Nama Skema</label>
                        <input type="text" class="form-control" id="nama-{{ $skema->id }}"
                               name="nama" value="{{ $skema->nama }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="pendapatan-{{ $skema->id }}">
                            Uang Pendapatan
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" min="0" step="1000" class="form-control"
                                   id="pendapatan-{{ $skema->id }}"
                                   name="uang_pendapatan" value="{{ $skema->uang_pendapatan }}" required>
                        </div>
                        @if ($skema->downlines_count > 0)
                            <div class="form-text text-warning-emphasis">
                                <i class="fas fa-triangle-exclamation me-1"></i>
                                Mengubah nominal ini mengubah hitungan {{ $skema->downlines_count }} downline
                                yang memakainya, termasuk calon yang sudah mereka data sebelumnya.
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="deskripsi-{{ $skema->id }}">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi-{{ $skema->id }}"
                                  name="deskripsi" rows="3">{{ $skema->deskripsi }}</textarea>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1"
                               id="aktif-{{ $skema->id }}" name="aktif" {{ $skema->aktif ? 'checked' : '' }}>
                        <label class="form-check-label" for="aktif-{{ $skema->id }}">Aktif</label>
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

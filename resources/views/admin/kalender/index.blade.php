@extends('layouts.admin')

@section('title', 'Kalender Akademik')
@section('page-title', 'Kalender Akademik')

@section('content')
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-circle-check me-1"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-circle-exclamation me-1"></i>
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<div class="row g-4">

    {{-- Tambah --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Tambah Kalender</h5>
                {{-- Pembeda terpenting dari menu Tahun Ajar, dan harus dikatakan:
                     di sini TIDAK ada pilihan semester. Satu kalender memuat
                     ganjil dan genap sekaligus. --}}
                <p class="text-muted small mb-3">
                    Satu tahun ajar satu kalender &mdash; berkasnya memuat semester
                    ganjil dan genap sekaligus, jadi tidak ada pilihan semester di sini.
                </p>

                <form action="{{ route('admin.kalender.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="tahun_ajar" class="form-label fw-semibold">Tahun Ajar</label>
                        <input type="text" class="form-control @error('tahun_ajar') is-invalid @enderror"
                               id="tahun_ajar" name="tahun_ajar" placeholder="2026/2027"
                               value="{{ old('tahun_ajar') }}" required maxlength="20">
                        @error('tahun_ajar')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Format seperti 2026/2027.</div>
                    </div>

                    <div class="mb-3">
                        <label for="berkas" class="form-label fw-semibold">Berkas PDF</label>
                        <input type="file" accept="application/pdf"
                               class="form-control @error('berkas') is-invalid @enderror"
                               id="berkas" name="berkas">
                        @error('berkas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Maksimal 8 MB. Boleh dikosongkan dan diunggah belakangan.</div>
                    </div>

                    <div class="form-check mb-3">
                        {{-- Hidden 0 mendahului checkbox: checkbox yang tidak dicentang
                             tidak terkirim sama sekali, sehingga tanpa baris ini
                             nilainya tidak pernah bisa kembali ke nonaktif. --}}
                        <input type="hidden" name="aktif" value="0">
                        <input class="form-check-input" type="checkbox" value="1"
                               id="aktif" name="aktif" {{ old('aktif') ? 'checked' : '' }}>
                        <label class="form-check-label" for="aktif">Tampilkan ke publik</label>
                        <div class="form-text">Biarkan mati kalau kalendernya belum boleh diumumkan.</div>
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
                                <th class="ps-3">Tahun Ajar</th>
                                <th style="width: 150px;">Status</th>
                                <th style="width: 170px;">Diperbarui</th>
                                <th style="width: 110px;" class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $k)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $k->tahun_ajar }}</td>

                                    {{-- Tiga keadaan yang perlu dibedakan sekilas: tayang,
                                         terunggah tapi belum diumumkan, dan berkas yang
                                         jalurnya tercatat tetapi fisiknya tidak ada. --}}
                                    <td data-label="Status">
                                        @if ($k->tayang())
                                            <a href="{{ route('kalender-akademik') }}" target="_blank" rel="noopener"
                                               class="badge bg-success text-decoration-none" title="Lihat halaman publiknya">
                                                <i class="fas fa-check me-1"></i>Tayang
                                            </a>
                                        @elseif ($k->punyaBerkas())
                                            <span class="badge bg-secondary" title="Berkasnya ada, tetapi belum ditampilkan ke publik">
                                                Belum tayang
                                            </span>
                                        @elseif ($k->berkas)
                                            <span class="badge bg-danger" title="Jalurnya tercatat tetapi berkasnya tidak ada di server">
                                                Berkas hilang
                                            </span>
                                        @else
                                            <span class="badge bg-light text-dark border">Belum ada berkas</span>
                                        @endif
                                    </td>

                                    <td class="text-muted small" data-label="Diperbarui">
                                        {{ \App\Support\Waktu::lengkap($k->updated_at) }}
                                    </td>

                                    <td class="text-end pe-3 sel-aksi">
                                        @if ($k->punyaBerkas())
                                            <a href="{{ asset($k->berkas) }}" target="_blank" rel="noopener"
                                               class="btn btn-sm btn-outline-secondary me-1" title="Buka berkasnya">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        @endif

                                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                                data-bs-toggle="modal" data-bs-target="#editKal{{ $k->id }}"
                                                title="Ubah">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <form action="{{ route('admin.kalender.destroy', $k->id) }}" method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Hapus kalender {{ $k->tahun_ajar }} beserta berkasnya?')">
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
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="fa-regular fa-calendar mb-2" style="font-size: 2rem;"></i>
                                        <p class="mb-0">Belum ada kalender akademik.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($daftar->hasPages())
                <div class="card-footer bg-white border-0">
                    {{ $daftar->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal ubah, satu per baris --}}
@foreach ($daftar as $k)
    @php($bag = $errors->getBag("kalender{$k->id}"))
    <div class="modal fade" id="editKal{{ $k->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('admin.kalender.update', $k->id) }}"
                  method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Ubah Kalender {{ $k->tahun_ajar }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="ta{{ $k->id }}" class="form-label fw-semibold">Tahun Ajar</label>
                        <input type="text" class="form-control {{ $bag->has('tahun_ajar') ? 'is-invalid' : '' }}"
                               id="ta{{ $k->id }}" name="tahun_ajar"
                               value="{{ old('tahun_ajar', $k->tahun_ajar) }}" required maxlength="20">
                        @if ($bag->has('tahun_ajar'))
                            <div class="invalid-feedback">{{ $bag->first('tahun_ajar') }}</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="file{{ $k->id }}" class="form-label fw-semibold">Berkas PDF</label>

                        @if ($k->punyaBerkas())
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <a href="{{ asset($k->berkas) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-file-pdf me-1"></i> Lihat berkas sekarang
                                </a>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" value="1"
                                           id="hapusf{{ $k->id }}" name="hapus_berkas">
                                    <label class="form-check-label small text-danger" for="hapusf{{ $k->id }}">
                                        Hapus berkasnya
                                    </label>
                                </div>
                            </div>
                        @elseif ($k->berkas)
                            {{-- Jalurnya tercatat tetapi berkasnya tidak ada. Dikatakan
                                 terus terang: tanpa ini halaman publiknya cuma tampil
                                 kosong dan tidak ada yang tahu sebabnya. --}}
                            <div class="alert alert-warning py-2 px-3 small">
                                Berkasnya tidak ditemukan di server. Unggah ulang.
                            </div>
                        @endif

                        <input type="file" accept="application/pdf"
                               class="form-control {{ $bag->has('berkas') ? 'is-invalid' : '' }}"
                               id="file{{ $k->id }}" name="berkas">
                        @if ($bag->has('berkas'))
                            <div class="invalid-feedback">{{ $bag->first('berkas') }}</div>
                        @endif
                        <div class="form-text">
                            @if ($k->punyaBerkas())
                                Pilih berkas baru untuk mengganti yang sekarang.
                            @else
                                Maksimal 8 MB.
                            @endif
                        </div>
                    </div>

                    <div class="form-check">
                        <input type="hidden" name="aktif" value="0">
                        <input class="form-check-input" type="checkbox" value="1"
                               id="aktiff{{ $k->id }}" name="aktif" {{ $k->aktif ? 'checked' : '' }}>
                        <label class="form-check-label" for="aktiff{{ $k->id }}">Tampilkan ke publik</label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-save me-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

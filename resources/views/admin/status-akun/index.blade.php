@extends('layouts.admin')

@section('title', 'Status Akun Mahasiswa')
@section('page-title', 'Status Akun Mahasiswa')

@section('content')

@include('admin.users.partials.password-baru')

<p class="text-muted mb-3">
    Siapa yang sudah mengambil password akunnya, dan siapa yang belum.
</p>

{{-- Ringkasan. Dua kolom di ponsel: kartu yang bertumpuk satu-satu
     menghabiskan layar sebelum daftarnya terlihat. --}}
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Sudah dikirimi password</div>
                <div class="fs-4 fw-bold text-success">{{ $jumlah['sudah_dikirim'] }}</div>
                <div class="text-muted" style="font-size:.75rem;">dari {{ $jumlah['semua'] }} mahasiswa</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Sudah pernah masuk</div>
                <div class="fs-4 fw-bold">{{ $jumlah['sudah_login'] }}</div>
                <div class="text-muted" style="font-size:.75rem;">akunnya benar-benar dipakai</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Belum ada tanda</div>
                <div class="fs-4 fw-bold text-secondary">{{ $jumlah['belum'] }}</div>
                <div class="text-muted" style="font-size:.75rem;">punya email, belum mengambil</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
                <div class="text-muted small">Tanpa alamat email</div>
                <div class="fs-4 fw-bold text-danger">{{ $jumlah['tanpa_email'] }}</div>
                <div class="text-muted" style="font-size:.75rem;">tidak bisa dikirimi</div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <ul class="nav nav-pills nav-geser">
        @php($adaKeadaan = array_key_exists((string) $keadaan, \App\Http\Controllers\Admin\StatusAkunController::KEADAAN))
        <li class="nav-item">
            <a class="nav-link py-1 px-3 {{ ! $adaKeadaan ? 'active' : '' }}"
               style="{{ ! $adaKeadaan ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
               href="{{ route('admin.status-akun.index', array_filter(['q' => request('q')])) }}">
                Semua
                <span class="badge rounded-pill bg-light text-dark ms-1">{{ $jumlah['semua'] }}</span>
            </a>
        </li>
        @foreach (\App\Http\Controllers\Admin\StatusAkunController::KEADAAN as $nilai => $label)
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $keadaan === $nilai ? 'active' : '' }}"
                   style="{{ $keadaan === $nilai ? 'background-color:#0d1b2a;' : 'color:#6c7a90;' }}"
                   href="{{ route('admin.status-akun.index', array_filter([
                        'keadaan' => $nilai, 'q' => request('q'),
                   ])) }}">
                    {{ $label }}
                    <span class="badge rounded-pill bg-light text-dark ms-1">{{ $jumlah[$nilai] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>

<form method="GET" action="{{ route('admin.status-akun.index') }}" class="row g-2 mb-3 align-items-end">
    <input type="hidden" name="keadaan" value="{{ $keadaan }}">
    <div class="col-12 col-md-4">
        <label class="form-label small text-muted mb-1">Cari</label>
        <input type="text" class="form-control form-control-sm" name="q"
               value="{{ request('q') }}" placeholder="Nama, NIM, atau email">
    </div>
    <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-dark flex-grow-1">
            <i class="fas fa-filter me-1"></i>Terapkan
        </button>
        @if (request('q'))
            <a href="{{ route('admin.status-akun.index', array_filter(['keadaan' => $keadaan])) }}"
               class="btn btn-sm btn-outline-secondary flex-shrink-0" title="Bersihkan filter">
                <i class="fas fa-xmark"></i>
            </a>
        @endif
    </div>
</form>

<p class="text-muted small mb-3">
    <i class="fas fa-circle-info me-1"></i>
    <strong>Belum ada tanda</strong> tidak selalu berarti belum pernah menerima. Pengiriman
    sebelum penandanya dipasang tidak meninggalkan jejak, jadi yang bisa dipastikan hanyalah:
    tidak tercatat pernah dikirim, dan belum pernah berhasil masuk. Mahasiswa yang sudah pernah
    masuk sudah pasti pernah menerima passwordnya, walau tanggal kirimnya tidak tercatat.
</p>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tabel-kartu">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Mahasiswa</th>
                        <th>Email</th>
                        <th style="width: 180px;">Password dikirim</th>
                        <th style="width: 180px;">Terakhir masuk</th>
                        <th style="width: 90px;" class="text-end pe-3">Kirim</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $mhs)
                        <tr>
                            <td class="ps-3" data-label="Mahasiswa">
                                <div class="fw-semibold">{{ $mhs->nama_lengkap ?? $mhs->name }}</div>
                                <small class="text-muted">
                                    {{ $mhs->nim ?? '—' }}
                                    @if ($mhs->prodi)
                                        &middot; {{ $mhs->prodi->nama_prodi }}
                                    @endif
                                </small>
                            </td>

                            <td class="small" data-label="Email" style="word-break: break-all;">
                                @if (filled($mhs->email))
                                    {{ $mhs->email }}
                                @else
                                    <span class="badge bg-danger-subtle text-danger-emphasis">
                                        Belum ada email
                                    </span>
                                @endif
                            </td>

                            <td class="small" data-label="Password dikirim">
                                @if ($mhs->password_dikirim_pada)
                                    <span class="text-success fw-semibold">
                                        {{ \App\Support\Waktu::lengkap($mhs->password_dikirim_pada) }}
                                    </span>
                                @elseif ($mhs->terakhir_login_pada)
                                    {{-- Pasti pernah dikirim — kalau tidak, ia tidak akan
                                         pernah bisa masuk. Hanya tanggalnya yang tidak
                                         tercatat, dan itu disebut apa adanya. --}}
                                    <span class="text-muted">Sebelum dicatat</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td class="small text-muted" data-label="Terakhir masuk">
                                {{ $mhs->terakhir_login_pada
                                    ? \App\Support\Waktu::lengkap($mhs->terakhir_login_pada)
                                    : 'Belum pernah' }}
                            </td>

                            <td class="text-end pe-3" data-label="Kirim">
                                @if (filled($mhs->email))
                                    <form action="{{ route('admin.users.kirim-password', $mhs->id) }}"
                                          method="POST" class="d-inline"
                                          onsubmit="return confirm('Buat password baru untuk {{ $mhs->nama ?? $mhs->name }} dan kirim ke {{ $mhs->email }}?\n\nPassword lamanya langsung berhenti berlaku.')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                title="Kirim password baru ke {{ $mhs->email }}">
                                            <i class="fas fa-key"></i>
                                        </button>
                                    </form>
                                @else
                                    <button class="btn btn-sm btn-outline-secondary" disabled
                                            title="Akun ini belum punya alamat email">
                                        <i class="fas fa-key"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="fas fa-user-check fa-2x mb-2 d-block opacity-25"></i>
                                Tidak ada mahasiswa yang cocok dengan penyaringan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($daftar->hasPages())
    <div class="mt-3">
        {{ $daftar->links() }}
    </div>
@endif

@endsection

{{-- Layout admin memanggil @yield('scripts'), bukan @stack. Blok ini harus
     berada di luar section content, kalau tidak isinya tidak pernah muncul. --}}
@section('scripts')
    @include('admin.users.partials.password-baru-skrip')
@endsection

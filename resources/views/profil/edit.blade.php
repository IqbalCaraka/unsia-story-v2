{{-- Semua role memakai layout panel yang sama; isi sidebar menyesuaikan role. --}}
@extends('layouts.admin')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')

@section('styles')
<style>
    /* Avatar: foto kalau ada, kalau tidak inisial di atas latar gelap. */
    .avatar {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        object-fit: cover;
        background-color: #0d1b2a;
        color: #f0c040;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 600;
        flex-shrink: 0;
    }
</style>
@endsection

@section('content')

<div class="row g-3">
    {{-- Ringkasan akun --}}
    <div class="col-lg-4">
        <div class="card border-0 mb-3">
            <div class="card-body p-4 text-center">
                @if ($user->foto_url)
                    <img src="{{ $user->foto_url }}" alt="Foto profil" class="avatar mx-auto mb-3">
                @else
                    <div class="avatar mx-auto mb-3">{{ $user->inisial }}</div>
                @endif

                <h6 class="fw-bold mb-1">{{ $user->nama ?? $user->name }}</h6>
                <p class="text-muted small mb-2">{{ $user->email ?? 'Tanpa email' }}</p>

                @if ($user->isSuperadmin())
                    <span class="badge rounded-pill" style="background-color:#f0c040;color:#0d1b2a;">
                        {{ $user->roleLabel() }}
                    </span>
                @elseif ($user->isAdmin())
                    <span class="badge rounded-pill" style="background-color:#0d1b2a;color:#f0c040;">
                        {{ $user->roleLabel() }}
                    </span>
                @else
                    <span class="badge rounded-pill bg-light text-dark border">{{ $user->roleLabel() }}</span>
                @endif

                @if ($user->foto_profil)
                    <form action="{{ route('profil.foto.hapus') }}" method="POST" class="mt-3"
                          onsubmit="return confirm('Hapus foto profil?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-trash-alt me-1"></i>Hapus Foto
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Data akademik, read-only --}}
        @if ($user->isMahasiswa())
            <div class="card border-0">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-uppercase text-muted small mb-3">Data Akademik</h6>

                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted fw-normal">NIM</dt>
                        <dd class="col-7 fw-semibold">{{ $user->nim ?? '—' }}</dd>

                        <dt class="col-5 text-muted fw-normal">Program Studi</dt>
                        <dd class="col-7">{{ $user->prodi->nama_prodi ?? '—' }}</dd>

                        <dt class="col-5 text-muted fw-normal">Tahun Ajar</dt>
                        <dd class="col-7">{{ $user->tahunAjar->label ?? '—' }}</dd>

                        {{-- Jalur masuk perlu terbaca mahasiswa sendiri, bukan
                             hanya admin: jalur inilah yang menentukan apakah ia
                             berhak cashback, jadi tanpa ditampilkan di sini
                             hilangnya menu Cashback tidak punya penjelasan apa
                             pun dari sisi mahasiswa. --}}
                        <dt class="col-5 text-muted fw-normal">Jalur Masuk</dt>
                        <dd class="col-7 mb-0">{{ $user->jalur_masuk ?: '—' }}</dd>
                    </dl>

                    {{-- Hanya muncul bagi jalur yang memang tertutup, dan
                         alasannya disebut. Tanpa ini mahasiswa membaca
                         "Beasiswa" di profilnya lalu tetap mencari menu
                         Cashback yang tidak ada. --}}
                    @if ($user->jalurTanpaCashback())
                        <div class="alert alert-secondary border-0 small mt-3 mb-0">
                            <i class="fas fa-circle-info me-1"></i>
                            Mahasiswa jalur <strong>{{ $user->jalur_masuk }}</strong> tidak mengajukan
                            cashback, karena biaya pendaftaran yang menjadi dasar cashback tidak
                            Anda bayarkan.
                        </div>
                    @endif

                    <div class="alert alert-light border small mt-3 mb-0">
                        <i class="fas fa-lock me-1 text-muted"></i>
                        Data akademik hanya bisa diubah oleh admin.
                        @if (! $user->jalur_masuk)
                            {{-- Kolom jalur masuk baru ada, jadi data mahasiswa
                                 lama memang kosong. Dijelaskan, supaya tanda "—"
                                 tidak terbaca sebagai data yang hilang. --}}
                            Jalur masuk yang masih kosong belum pernah tercatat — hubungi admin
                            bila perlu dilengkapi.
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Form ubah profil --}}
    <div class="col-lg-8">
        <div class="card border-0 mb-3">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Ubah Profil</h6>

                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                        <input type="text" class="form-control @error('nama') is-invalid @enderror"
                               id="nama" name="nama"
                               value="{{ old('nama', $user->nama ?? $user->name) }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">
                            Email
                            @unless ($user->isPengelola())
                                <span class="badge bg-light text-muted fw-normal">opsional</span>
                            @endunless
                        </label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="email" name="email" value="{{ old('email', $user->email) }}"
                               {{ $user->isPengelola() ? 'required' : '' }}>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @if ($user->isPengelola())
                            <div class="form-text">Email ini yang Anda pakai untuk login.</div>
                        @endif
                    </div>

                    <div class="mb-4">
                        <label for="foto_profil" class="form-label fw-semibold">Foto Profil</label>
                        <input type="file" class="form-control @error('foto_profil') is-invalid @enderror"
                               id="foto_profil" name="foto_profil" accept="image/*">
                        @error('foto_profil')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">JPG, PNG, atau WebP. Maksimal 2 MB.</div>
                        <div id="pratinjauFoto" class="mt-2"></div>
                    </div>

                    <hr class="my-4">

                    <h6 class="fw-bold mb-1">Ganti Password</h6>
                    <p class="text-muted small mb-3">Kosongkan seluruhnya jika tidak ingin mengganti password.</p>

                    <div class="mb-3">
                        <label for="password_lama" class="form-label fw-semibold">Password Saat Ini</label>
                        <input type="password" class="form-control @error('password_lama') is-invalid @enderror"
                               id="password_lama" name="password_lama" autocomplete="current-password">
                        @error('password_lama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label fw-semibold">Password Baru</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                   id="password" name="password" autocomplete="new-password">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label fw-semibold">
                                Konfirmasi Password Baru
                            </label>
                            <input type="password" class="form-control" id="password_confirmation"
                                   name="password_confirmation" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-gold">
                            <i class="fas fa-save me-2"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

@endsection

@section('scripts')
<script>
    document.getElementById('foto_profil').addEventListener('change', function (e) {
        const pratinjau = document.getElementById('pratinjauFoto');
        pratinjau.innerHTML = '';

        if (e.target.files && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = function (ev) {
                const img = document.createElement('img');
                img.src = ev.target.result;
                img.className = 'rounded-circle shadow-sm';
                img.style.width = '96px';
                img.style.height = '96px';
                img.style.objectFit = 'cover';
                pratinjau.appendChild(img);
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });
</script>
@endsection

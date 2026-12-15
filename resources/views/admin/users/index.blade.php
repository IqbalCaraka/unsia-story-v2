@extends('layouts.admin')

@section('title', 'Pengguna')
@section('page-title', 'Manajemen Pengguna')

@section('content')

{{-- Password baru, ditampilkan SEKALI.

     Isinya tidak tersimpan di mana pun — hanya numpang lewat di flash
     session. Begitu halaman ini dimuat ulang, angkanya hilang selamanya dan
     satu-satunya cara mendapatkannya lagi adalah membuat password baru.
     Karena itu peringatannya ditulis tegas, bukan sebagai catatan kecil. --}}
@if (session('passwordBaru'))
    <div class="alert alert-warning border-warning shadow-sm mb-4">
        <div class="d-flex align-items-start">
            <i class="fas fa-key fa-lg me-3 mt-1"></i>
            <div class="flex-grow-1">
                <div class="fw-bold mb-1">
                    Password baru untuk {{ session('passwordBaruUntuk') }}
                </div>
                <p class="small mb-2">
                    Sudah dikirim ke emailnya. Yang di bawah ini hanya untuk jaga-jaga kalau
                    emailnya tidak sampai — <strong>salin sekarang</strong>, sebab begitu halaman
                    ini ditinggalkan atau dimuat ulang, password ini hilang dan tidak bisa
                    dilihat lagi.
                </p>
                <div class="input-group" style="max-width: 420px;">
                    <input type="text" id="passwordBaru" class="form-control font-monospace fw-bold"
                           value="{{ session('passwordBaru') }}" readonly
                           onclick="this.select()">
                    <button class="btn btn-outline-dark" type="button" id="salinPassword">
                        <i class="fas fa-copy me-1"></i>Salin
                    </button>
                </div>
            </div>
        </div>
    </div>

@endif

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">Kelola akun admin dan mahasiswa</p>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.users.import') }}" class="btn btn-outline-secondary">
            <i class="fas fa-file-excel me-2"></i>Impor Massal
        </a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-gold">
            <i class="fas fa-user-plus me-2"></i>Tambah Pengguna
        </a>
    </div>
</div>

{{-- Filter --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold mb-1">Cari</label>
                <input type="text" class="form-control" id="q" name="q" value="{{ request('q') }}"
                       placeholder="Nama, NIM, atau email">
            </div>
            <div class="col-md-3">
                <label for="filterRole" class="form-label small fw-semibold mb-1">Role</label>
                <select class="form-select" id="filterRole" name="role">
                    <option value="">Semua role</option>
                    <option value="superadmin" {{ request('role') === 'superadmin' ? 'selected' : '' }}>Super Admin</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="mahasiswa" {{ request('role') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                    <option value="downline" {{ request('role') === 'downline' ? 'selected' : '' }}>Downline</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filterProdi" class="form-label small fw-semibold mb-1">Program Studi</label>
                <select class="form-select" id="filterProdi" name="prodi_id">
                    <option value="">Semua prodi</option>
                    @foreach ($prodiList as $prodi)
                        <option value="{{ $prodi->id }}"
                            {{ (int) request('prodi_id') === $prodi->id ? 'selected' : '' }}>
                            {{ $prodi->nama_prodi }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-outline-secondary" title="Terapkan filter">
                    <i class="fas fa-search"></i>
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
                        <th style="width: 140px;">NIM</th>
                        <th style="width: 160px;">Program Studi</th>
                        <th style="width: 150px;">Tahun Ajar</th>
                        <th style="width: 110px;">Role</th>
                        <th style="width: 110px;" class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $index => $user)
                        <tr>
                            <td class="ps-3 text-muted d-none d-lg-table-cell">{{ $users->firstItem() + $index }}</td>
                            <td>
                                <div class="fw-semibold">{{ $user->nama ?? $user->name }}</div>
                                <small class="text-muted">{{ $user->email ?? '—' }}</small>
                                @if ($user->downline)
                                    <div>
                                        <small class="text-muted">
                                            {{ $user->downline->kode_downline }}
                                            &middot; {{ $user->downline->skema->nama ?? 'tanpa skema' }}
                                        </small>
                                    </div>
                                @endif
                            </td>
                            <td class="text-muted" data-label="NIM">{{ $user->nim ?? '—' }}</td>
                            <td class="text-muted" data-label="Program studi">{{ $user->prodi->nama_prodi ?? '—' }}</td>
                            <td class="text-muted small">
                                {{ $user->tahunAjar->label ?? '—' }}
                                @if ($user->gelombang)
                                    <div class="text-muted">Gelombang {{ $user->gelombang }}</div>
                                @endif
                                {{-- Jalur masuk menempel pada kolom periode, bukan
                                     kolom sendiri: ketiganya menjawab pertanyaan yang
                                     sama — kapan dan lewat mana mahasiswa ini masuk. --}}
                                @if ($user->jalur_masuk)
                                    <div class="text-muted">{{ $user->jalur_masuk }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($user->isSuperadmin())
                                    <span class="badge rounded-pill"
                                          style="background-color: #f0c040; color: #0d1b2a;">Super Admin</span>
                                @elseif ($user->isAdmin())
                                    <span class="badge rounded-pill"
                                          style="background-color: #0d1b2a; color: #f0c040;">Admin</span>
                                @elseif ($user->isDownline())
                                    <span class="badge rounded-pill"
                                          style="background-color: #7b1fa2; color: #fff;">Downline</span>
                                    @if ($user->downline && ! $user->downline->aktif())
                                        <span class="badge rounded-pill bg-secondary">Tidak Aktif</span>
                                    @endif
                                @else
                                    {{-- roleLabel() dipakai, bukan teks tetap, supaya role baru
                                         tidak lagi salah tampil sebagai "Mahasiswa". --}}
                                    <span class="badge rounded-pill bg-light text-dark border">{{ $user->roleLabel() }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-3 sel-aksi">
                                <a href="{{ route('admin.users.edit', $user->id) }}"
                                   class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>

                                {{-- Kirim password baru.

                                     Disembunyikan untuk akun sendiri: tombol ini
                                     mengganti password pemiliknya, dan tidak ada
                                     gunanya melakukan itu pada akun yang sedang
                                     dipakai. Akun tanpa email ditampilkan dalam
                                     keadaan mati beserta alasannya, bukan
                                     dihilangkan — tombol yang hilang tanpa
                                     penjelasan membuat orang mengira fiturnya
                                     rusak. --}}
                                @if ($user->id !== auth()->id())
                                    @if (filled($user->email))
                                        <form action="{{ route('admin.users.kirim-password', $user->id) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Buat password baru untuk {{ $user->nama ?? $user->name }} dan kirim ke {{ $user->email }}?\n\nPassword lamanya langsung berhenti berlaku.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary me-1"
                                                    title="Kirim password baru ke {{ $user->email }}">
                                                <i class="fas fa-key"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-outline-secondary me-1" disabled
                                                title="Akun ini belum punya alamat email">
                                            <i class="fas fa-key"></i>
                                        </button>
                                    @endif
                                @endif

                                @if ($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Hapus pengguna {{ $user->nama ?? $user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                @else
                                    <button class="btn btn-sm btn-outline-secondary" disabled
                                            title="Akun Anda sendiri">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-users mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">
                                    Belum ada pengguna yang cocok.
                                    <a href="{{ route('admin.users.create') }}">Tambah sekarang</a>
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($users->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $users->links() }}
    </div>
@endif

@endsection

{{-- Layout admin memanggil @yield('scripts'), bukan @stack. Blok ini harus
     berada di luar section content, kalau tidak isinya tidak pernah muncul. --}}
@section('scripts')
<script>
    document.getElementById('salinPassword')?.addEventListener('click', function () {
        const kotak = document.getElementById('passwordBaru');
        kotak.select();

        const selesai = () => {
            this.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin';
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-copy me-1"></i>Salin';
            }, 2000);
        };

        // navigator.clipboard hanya tersedia di koneksi aman. execCommand sudah
        // usang tetapi masih jalan, dan dipakai sebagai cadangan supaya
        // tombolnya tidak diam saja kalau panel dibuka lewat http biasa.
        if (navigator.clipboard) {
            navigator.clipboard.writeText(kotak.value).then(selesai);
        } else {
            document.execCommand('copy');
            selesai();
        }
    });
</script>
@endsection

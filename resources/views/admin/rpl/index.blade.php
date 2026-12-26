@extends('layouts.admin')

@section('title', 'Konversi Mata Kuliah')
@section('page-title', 'Konversi Mata Kuliah')

@section('content')
@php

    // Tautan tab sengaja TIDAK membawa `page`. Berpindah tab sambil tetap di
    // halaman 7 bisa mendarat di luar jangkauan tab yang lebih pendek, dan
    // halaman kosong di sana terbaca sebagai "tidak ada prospeknya" — kebalikan
    // dari kenyataannya.
    $dasarTab = array_filter([
        'rentang' => request('rentang'),
        'dari' => request('dari'),
        'sampai' => request('sampai'),
        'cari' => $cari,
    ]);

    // Tab = STATUS, bukan jenis. Yang paling sering dicari admin saat membuka
    // halaman ini adalah "siapa yang belum saya chat", bukan "siapa yang jalur
    // alih jenjang" — jadi status yang pantas berada di tempat paling mudah
    // dijangkau. Jenis turun jadi penyaring di sebelahnya.
    $tab = [
        'pending' => ['label' => 'Belum dichat', 'jumlah' => $ringkasan['belum'], 'warna' => 'warning text-dark'],
        'contacted' => ['label' => 'Sudah dichat', 'jumlah' => $ringkasan['sudah'], 'warna' => 'success'],
        '' => ['label' => 'Semua', 'jumlah' => $ringkasan['orang'], 'warna' => 'secondary'],
    ];

    // Tab membawa jenis yang sedang dipilih, dan sebaliknya — menekan salah
    // satunya seharusnya mempersempit, bukan membuang pilihan yang satu lagi.
    $dasarStatus = $dasarTab + array_filter(['jenis' => request('jenis')]);
    $dasarJenis = $dasarTab + array_filter(['status' => $status]);
@endphp

{{-- Peringatan nomor polos. Hanya muncul kalau memang masih ada, dan hilang
     sendiri begitu semuanya terenkripsi — jadi ia tidak menjadi hiasan tetap
     yang lama-lama tidak dibaca siapa pun. --}}
@if ($nomorPolos > 0)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="fas fa-unlock me-1"></i>
            <strong>{{ number_format($nomorPolos, 0, ',', '.') }} nomor</strong> masih tersimpan
            tanpa enkripsi di basis data &mdash; terkumpul sebelum enkripsi ini dipasang.
            <div class="small text-muted mt-1">
                Nomor baru otomatis terenkripsi. Yang lama perlu sekali tekan di sini.
            </div>
        </div>

        <form action="{{ route('admin.rpl.enkripsi-nomor') }}" method="POST"
              onsubmit="return confirm('Enkripsi {{ $nomorPolos }} nomor yang masih polos? Nomornya tetap tampil asli di panel ini.')">
            @csrf
            <button type="submit" class="btn btn-sm btn-dark text-nowrap">
                <i class="fas fa-lock me-1"></i> Enkripsi sekarang
            </button>
        </form>
    </div>
@endif

@include('admin.rpl.partials.statistik')

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-circle-check me-1"></i>
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-3 pb-0">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
            <ul class="nav nav-tabs card-header-tabs mb-0">
                @foreach ($tab as $nilai => $isi)
                    <li class="nav-item">
                        <a class="nav-link {{ $status === ($nilai ?: null) ? 'active' : '' }}"
                           href="{{ route('admin.rpl.index', array_filter($dasarStatus + ['status' => $nilai])) }}">
                            {{ $isi['label'] }}
                            <span class="badge rounded-pill bg-{{ $isi['warna'] }} ms-1">
                                {{ number_format($isi['jumlah'], 0, ',', '.') }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- Jenis juga menyaring daftarnya saja, sama seperti tab status.
                 Diletakkan berdampingan supaya cakupan keduanya terbaca sama. --}}
            <div class="btn-group btn-group-sm mb-2" role="group" aria-label="Saring jenis konversi">
                <a class="btn {{ ! request('jenis') ? 'btn-dark' : 'btn-outline-secondary' }}"
                   href="{{ route('admin.rpl.index', array_filter($dasarJenis)) }}">Semua jenis</a>
                @foreach (\App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK as $kunci => $pendek)
                    <a class="btn {{ request('jenis') === $kunci ? 'btn-dark' : 'btn-outline-secondary' }}"
                       href="{{ route('admin.rpl.index', array_filter($dasarJenis + ['jenis' => $kunci])) }}">
                        {{ $pendek }}
                        <span class="text-muted">{{ $ringkasan['per_jenis'][$kunci] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card-body">
        {{-- Angka di tab adalah banyaknya PENGISIAN, sedangkan daftarnya satu
             baris per ORANG. Keduanya memang berbeda, dan perbedaan itu harus
             dikatakan — kalau tidak, tab bertuliskan 40 di atas daftar berisi
             12 baris terbaca sebagai data yang hilang. --}}
        @if ($orang->total() > 0 && $ringkasan['total'] !== $ringkasan['orang'])
            <p class="text-muted small mb-3">
                <i class="fas fa-user-group me-1"></i>
                Satu baris = satu orang. Formulir diisi
                <strong>{{ number_format($ringkasan['total'], 0, ',', '.') }} kali</strong>
                oleh <strong>{{ number_format($ringkasan['orang'], 0, ',', '.') }} orang</strong> —
                pengisian berulang dari nomor yang sama digabung jadi satu baris.
            </p>
        @endif

        @if ($orang->total() === 0)
            <p class="text-center py-5 mb-0">
                @if ($status === 'pending' && $ringkasan['orang'] > 0)
                    {{-- Keadaan yang pantas dirayakan, bukan dilaporkan sebagai
                         kekosongan. "Tidak ada data" dan "semua sudah selesai"
                         adalah dua hal yang sangat berbeda. --}}
                    <span class="text-success">
                        <i class="fas fa-circle-check me-1"></i>
                        Semua prospek sudah dichat.
                    </span>
                @elseif ($cari)
                    <span class="text-muted">Tidak ada prospek yang cocok dengan <strong>{{ $cari }}</strong>.</span>
                @elseif (request('jenis') || $status)
                    <span class="text-muted">Belum ada prospek yang cocok dengan penyaring ini.</span>
                @elseif ($dari || $sampai || $rentang !== 'semua')
                    <span class="text-muted">Belum ada prospek pada rentang yang dipilih.</span>
                @else
                    <span class="text-muted">Belum ada yang mengisi formulir di halaman Konversi Mata Kuliah.</span>
                @endif
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama</th>
                            <th>Nomor</th>
                            <th>Jenis</th>
                            <th>Prodi cocok</th>
                            <th class="text-end">Isi</th>
                            <th>Terakhir</th>
                            <th class="text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orang as $o)
                            {{-- Seluruh turunan satu baris dihitung di SATU blok.
                                 Arahan php bentuk sebaris sengaja dihindari di berkas
                                 ini: Blade memasangkan pembuka dan penutup blok php
                                 lebih dulu, dan bentuk sebaris ikut terhitung sebagai
                                 pembuka - sehingga ia berpasangan dengan penutup blok
                                 lain di bawahnya dan menelan semua yang ada di
                                 antaranya, tanpa galat yang menyebut barisnya. --}}
                            @php
                                $wakil = $o['wakil'];
                                $followUp = $wakil->tautanFollowUp();
                                $pendek = array_search(
                                    $wakil->jenis_rpl,
                                    \App\Http\Controllers\KonversiController::JENIS_LABEL,
                                    true
                                );
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $wakil->nama }}
                                        {{-- Penandanya ikut terlihat di tab "Semua", kalau
                                             tidak satu-satunya cara mengetahui statusnya
                                             adalah berpindah tab dan membandingkan sendiri. --}}
                                        @if ($wakil->sudahDichat())
                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle ms-1"
                                                  style="font-weight:600;">sudah dichat</span>
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size:.78rem;">{{ $wakil->email }}</div>
                                    {{-- Iklan yang membawanya, kalau tercatat.
                                         JANGAN TERTUKAR dengan kolom `sumber`
                                         pada tabel yang sama: `sumber` menyebut
                                         formulirnya ("RPL Konversi", "Tes Minat
                                         Bakat"), ini menyebut iklannya. --}}
                                    @if ($wakil->asal_kunjungan)
                                        <div class="text-muted" style="font-size:.78rem;" title="Asal kunjungan">
                                            <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                                            {{ $wakil->asal_kunjungan }}
                                        </div>
                                    @endif
                                </td>
                                <td style="font-variant-numeric: tabular-nums;">
                                    {{ $wakil->whatsapp }}
                                </td>
                                <td>
                                    <span class="badge {{ $pendek === 'pindahan' ? 'bg-primary' : ($pendek === 'alih_jenjang' ? 'bg-warning text-dark' : 'bg-secondary') }}"
                                          title="{{ $wakil->jenis_rpl }}">
                                        {{ $pendek !== false ? \App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK[$pendek] : ($wakil->jenis_rpl ?: '—') }}
                                    </span>
                                </td>
                                <td>
                                    @if (trim((string) $wakil->prodi_cocok) !== '')
                                        {{ $wakil->prodi_cocok }}
                                    @else
                                        <span class="text-muted">Tanpa hasil cocok</span>
                                    @endif
                                </td>
                                <td class="text-end" style="font-variant-numeric: tabular-nums;">
                                    @if ($o['jumlah'] > 1)
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"
                                              title="Mengisi formulir {{ $o['jumlah'] }} kali">
                                            {{ $o['jumlah'] }}&times;
                                        </span>
                                    @else
                                        <span class="text-muted">1&times;</span>
                                    @endif
                                </td>
                                <td class="text-muted" style="font-size:.8rem;">
                                    {{ $wakil->created_at->timezone(config('waktu.zona'))->locale(config('waktu.lokal', 'id'))->translatedFormat('j M Y, H:i') }}
                                </td>
                                <td class="text-end text-nowrap">
                                    {{-- Tombol follow up membawa pesan pembukanya sendiri,
                                         bukan sekadar membuka ruang chat kosong. Admin yang
                                         harus mengarang kalimat pembuka tiap kali akan
                                         menunda, dan prospek yang ditunda sama saja dengan
                                         prospek yang hilang. --}}
                                    @if ($followUp)
                                        <a href="{{ $followUp }}" target="_blank" rel="noopener"
                                           class="btn btn-sm btn-success">
                                            <i class="fab fa-whatsapp"></i> Follow up
                                        </a>
                                    @else
                                        {{-- Nomornya tidak bisa dijadikan tautan. Tombolnya
                                             tetap ada tapi mati, supaya barisnya tidak
                                             terbaca seolah sudah ditindaklanjuti. --}}
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                title="Nomornya tidak bisa dibuka di WhatsApp">
                                            <i class="fab fa-whatsapp"></i> Follow up
                                        </button>
                                    @endif

                                    {{-- Penanda TERPISAH dari tombol follow up. Membuka chat
                                         belum tentu berarti sudah menghubungi: tab bisa
                                         ditutup, pesannya bisa batal dikirim. Menandainya
                                         otomatis saat tombol diklik akan mengisi daftar
                                         "sudah dichat" dengan orang yang belum pernah
                                         dihubungi, dan daftar kerja yang berbohong lebih
                                         buruk daripada tidak ada daftar sama sekali. --}}
                                    @if ($wakil->sudahDichat())
                                        <form method="POST" class="d-inline"
                                              action="{{ route('admin.rpl.pending', $wakil->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                    title="Batalkan tanda, kembalikan ke belum dichat">
                                                <i class="fas fa-rotate-left"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" class="d-inline"
                                              action="{{ route('admin.rpl.contacted', $wakil->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-success"
                                                    title="Tandai sudah dichat">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>

                            {{-- Rincian pengisian disembunyikan di baris tersendiri,
                                 bukan dijejalkan ke kolom di atas: satu orang bisa
                                 mengisi berkali-kali dengan puluhan mata kuliah tiap
                                 kali, dan tabelnya akan jadi tidak terbaca. --}}
                            <tr>
                                <td colspan="7" class="pt-0 border-0">
                                    <details>
                                        <summary class="small text-muted" style="cursor:pointer;">
                                            Rincian {{ $o['jumlah'] > 1 ? $o['jumlah'].' pengisian' : 'pengisian' }}
                                        </summary>

                                        @foreach ($o['riwayat'] as $isi)
                                            @php
                                                $mk = $isi->mataKuliah();
                                                $tidakCocok = $isi->mataKuliahTidakCocok();
                                            @endphp
                                            <div class="mt-2 ps-3 small border-start">
                                                <div class="text-muted mb-1">
                                                    {{ $isi->created_at->timezone(config('waktu.zona'))->locale(config('waktu.lokal', 'id'))->translatedFormat('j M Y, H:i') }}
                                                    &middot; {{ $isi->jenis_rpl ?: 'jenis tidak dicatat' }}
                                                    &middot;
                                                    {{ trim((string) $isi->prodi_cocok) !== '' ? $isi->prodi_cocok : 'tanpa hasil cocok' }}
                                                    @if ($tidakCocok !== [])
                                                        <span class="badge bg-danger-subtle text-danger-emphasis ms-1">
                                                            {{ count($tidakCocok) }} tidak ditemukan
                                                        </span>
                                                    @endif
                                                    @if ($isi->email !== $wakil->email)
                                                        {{-- Email berbeda pada nomor yang sama: bisa salah
                                                             ketik, bisa dua orang berbagi satu nomor. Perlu
                                                             terlihat, bukan diam-diam tertutup wakilnya. --}}
                                                        <span class="badge bg-warning-subtle text-warning-emphasis ms-1"
                                                              title="Email berbeda dari pengisian terakhir">
                                                            {{ $isi->email }}
                                                        </span>
                                                    @endif
                                                </div>

                                                @if ($isi->jumlahMataKuliah() === 0)
                                                    <div class="text-muted fst-italic">Tidak ada mata kuliah tercatat.</div>
                                                @else
                                                    @if ($mk['dipilih'] !== [])
                                                        <div class="mb-1">
                                                            <span class="text-muted">Dipilih dari daftar:</span>
                                                            @foreach ($mk['dipilih'] as $nama)
                                                                <span class="badge bg-light text-dark border me-1">{{ $nama }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    @if ($mk['ketikan'] !== [])
                                                        <div>
                                                            <span class="text-muted">Diketik sendiri:</span>
                                                            @foreach ($mk['ketikan'] as $ft)
                                                                @php $status = $ft['status'] ?? 'tidak_cocok'; @endphp
                                                                <span class="badge me-1 {{ $status === 'cocok' ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : ($status === 'mungkin_cocok' ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-danger-subtle text-danger-emphasis border border-danger-subtle') }}"
                                                                      @if (! empty($ft['match'])) title="Dicocokkan ke: {{ $ft['match'] }}" @endif>
                                                                    {{ $ft['input'] }}
                                                                    @if (! empty($ft['match']))
                                                                        <i class="fas fa-arrow-right mx-1" style="font-size:.6rem;"></i>{{ $ft['match'] }}
                                                                    @endif
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                        @endforeach
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $orang->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Mata kuliah yang dicari orang tetapi belum ada padanannya. Dirangkum di
     controller, bukan di sini: ia butuh perulangan bersarang dan pengurutan,
     dan Blade bukan tempat menaruh keduanya. --}}
@if ($belumAda !== [])
    <div class="card border-0 shadow-sm mt-3">
        <div class="card-body">
            <div class="text-muted small text-uppercase fw-semibold mb-2" style="letter-spacing:.04em;">
                Mata kuliah yang belum ditemukan padanannya
            </div>
            <p class="text-muted small">
                Diketik sendiri oleh pengunjung di halaman ini, tetapi tidak cocok dengan satu pun
                mata kuliah di basis data konversi. Dihimpun dari seluruh pengisian orang-orang
                di halaman daftar ini.
            </p>
            <div>
                @foreach ($belumAda as $b)
                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle me-1 mb-1">
                        {{ $b['nama'] }}
                        @if ($b['jumlah'] > 1)
                            <span class="fw-bold">&times;{{ $b['jumlah'] }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    </div>
@endif
@endsection

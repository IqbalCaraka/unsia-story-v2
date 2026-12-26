@extends('layouts.admin')

@section('title', 'Callback Requests')
@section('page-title', 'Callback Requests')

@section('content')

<div class="mb-3">
    <p class="text-muted mb-0">Daftar permintaan untuk dihubungi dari pengunjung website</p>
</div>

@include('admin.callback.partials.statistik')

@php
    /* Penyaring yang sedang aktif, dibawa pada setiap tombol aksi.

       Controller sudah punya penyaringAktif() yang membaca penyaring dari
       permintaan lalu memasangnya kembali pada alamat tujuan. Tetapi tombol di
       sini mengirim ke alamat polos tanpa tanda tanya sama sekali, jadi yang
       dibaca selalu kosong dan penyaringnya tetap hilang — centang satu baris,
       dan admin terlempar ke halaman satu tanpa penyaring. Dengan pencarian,
       kehilangannya jauh lebih terasa: hasil pencarian ikut hilang tiap satu
       baris ditandai.

       array_filter membuang yang kosong, sehingga saat tidak ada penyaring
       aktif alamatnya tetap polos seperti sebelumnya. */
    $penyaring = array_filter([
        'rentang' => request('rentang'),
        'dari' => request('dari'),
        'sampai' => request('sampai'),
        'cari' => $cari,
        'status' => $status,
        'page' => request('page'),
    ]);

    /* Penyaring yang dibawa saat BERPINDAH TAB — sama dengan di atas, tanpa
       status dan tanpa halaman.

       Statusnya ditinggal karena justru itu yang sedang diganti. Halamannya
       ditinggal karena tiap tab punya jumlah baris sendiri: pindah dari
       halaman 4 tab "Semua" ke tab "Belum" yang cuma punya satu halaman
       mendarat di halaman kosong, dan itu terbaca seolah tidak ada yang
       belum ditindaklanjuti. */
    $dasarTab = array_filter([
        'rentang' => request('rentang'),
        'dari' => request('dari'),
        'sampai' => request('sampai'),
        'cari' => $cari,
    ]);

    // "Semua" memakai nilai khusus, bukan parameter kosong: tanpa parameter
    // berarti tab kerja, sebab itulah tab bawaan panel ini sekarang.
    $tab = [
        'pending' => ['label' => 'Belum ditindaklanjuti', 'jumlah' => $ringkasan['belum'], 'warna' => 'warning text-dark'],
        'contacted' => ['label' => 'Sudah dihubungi', 'jumlah' => $ringkasan['sudah'], 'warna' => 'success'],
        'wa_not_found' => ['label' => 'WA tidak ditemukan', 'jumlah' => $ringkasan['wa_tidak_ada'], 'warna' => 'secondary'],
        \App\Http\Controllers\Admin\CallbackRequestController::SEMUA => ['label' => 'Semua', 'jumlah' => $ringkasan['total'], 'warna' => 'dark'],
    ];

    // Label dan warna lencana status, disiapkan DI SINI bersama yang lain.
    //
    // Bukan di dalam perulangan barisnya: berkas ini memakai arahan php bentuk
    // sebaris di bawah, dan Blade memasangkan pembuka-penutup blok php lebih
    // dulu - bentuk sebaris ikut terhitung sebagai pembuka, sehingga satu blok
    // baru di tengah tabel akan berpasangan dengannya dan menelan @foreach-nya.
    $labelStatus = \App\Http\Controllers\Admin\CallbackRequestController::STATUS;
    $warnaStatus = [
        'pending' => 'warning text-dark',
        'contacted' => 'success',
        'wa_not_found' => 'secondary',
    ];
@endphp

{{-- Tab status.

     DITARUH DI DALAM KARTU DAFTAR, bukan di baris penyaring bersama rentang
     dan pencarian. Letaknya itu yang memberi tahu cakupannya: tab ini
     menyaring daftar di bawahnya saja, sementara ringkasan dan kedua grafik
     di atas tetap memuat semua status. Alasannya ada di controller — tiga
     dari empat kartu ringkasan adalah perbandingan antar status, dan
     menyaringnya menurut status justru membuang pembandingnya.

     Angka di tiap tab mengikuti rentang dan pencarian yang sedang aktif,
     karena diambil dari ringkasan yang sama. --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white pt-3 pb-0 px-3 border-bottom-0">
        <ul class="nav nav-tabs card-header-tabs">
            @foreach ($tab as $nilai => $t)
                @php($aktif = $status === ($nilai === \App\Http\Controllers\Admin\CallbackRequestController::SEMUA ? null : $nilai))
                <li class="nav-item">
                    <a class="nav-link {{ $aktif ? 'active fw-semibold' : 'text-muted' }}"
                       @if ($aktif) aria-current="page" @endif
                       href="{{ route('admin.callback.index', $dasarTab + ['status' => $nilai]) }}">
                        {{ $t['label'] }}
                        <span class="badge rounded-pill bg-{{ $t['warna'] }} ms-1">
                            {{ number_format($t['jumlah'], 0, ',', '.') }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tabel-kartu">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Nama</th>
                        <th>Kontak</th>
                        <th>Tanggal Hubungi</th>
                        <th>Waktu</th>
                        <th style="width: 120px;">Status</th>
                        <th style="width: 130px;">Masuk</th>
                        <th style="width: 150px;" class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($callbacks ?? [] as $index => $cb)
                        <tr class="{{ $cb->status === 'pending' ? '' : 'table-light' }}">
                            <td class="ps-3 text-muted d-none d-lg-table-cell">{{ $index + 1 }}</td>
                            {{-- Asal kunjungan ditumpuk di bawah nama, bukan
                                 diberi kolom sendiri. Tabelnya sudah delapan
                                 kolom dan sudah menciut di layar sedang;
                                 kolom kesembilan akan memakan ruang yang
                                 dibutuhkan kontak dan tombol aksi, demi satu
                                 keterangan yang tidak dibaca setiap hari. --}}
                            <td class="fw-semibold">
                                {{ $cb->nama }}
                                @if ($cb->asal_kunjungan)
                                    <div class="small fw-normal text-muted" title="Asal kunjungan">
                                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                                        {{ $cb->asal_kunjungan }}
                                    </div>
                                @endif
                            </td>
                            <td data-label="Kontak">
                                {{-- Tautan WhatsApp hanya kalau isinya memang nomor telepon.
                                     Form beranda menerima nomor MAUPUN email di isian yang
                                     sama, dan sebelumnya tautannya dibuat untuk apa pun
                                     isinya dengan sekadar membuang non-digit — sehingga
                                     sebuah email menghasilkan tautan ke "nomor" yang
                                     tersusun dari angka yang kebetulan ada di dalamnya. --}}
                                @if ($cb->tautanWa())
                                    <a href="{{ $cb->tautanWa() }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="text-decoration-none">
                                        <i class="fab fa-whatsapp text-success me-1"></i>{{ $cb->kontak }}
                                    </a>
                                @else
                                    {{ $cb->kontak }}
                                @endif

                                @if ($cb->email)
                                    <div class="small">
                                        <a href="mailto:{{ $cb->email }}" class="text-decoration-none text-muted">
                                            <i class="fas fa-envelope me-1"></i>{{ $cb->email }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            {{-- Permintaan dari halaman Minta Dihubungi tidak menyertakan
                                 tanggal. Ditampilkan "—", bukan diurai dengan Carbon:
                                 Carbon::parse(null) memulangkan hari ini, sehingga baris
                                 tanpa tanggal akan terbaca seolah dijanjikan hari ini. --}}
                            <td data-label="Tanggal hubungi">
                                {{ $cb->tanggal_hubungi ? $cb->tanggal_hubungi->format('d M Y') : '—' }}
                            </td>
                            <td data-label="Waktu">{{ $cb->waktu_hubungi }}</td>
                            {{-- Labelnya dibaca dari daftar status di controller, bukan
                                 ditulis ulang di sini. Status baru cukup ditambahkan di
                                 satu tempat, dan tidak ada lagi baris yang terbaca
                                 "Contacted" hanya karena ia bukan "pending". --}}
                            <td data-label="Status">
                                <span class="badge bg-{{ $warnaStatus[$cb->status] ?? 'dark' }}">
                                    {{ $labelStatus[$cb->status] ?? $cb->status }}
                                </span>
                            </td>
                            <td class="text-muted small" data-label="Masuk">{{ \App\Support\Waktu::lengkap($cb->created_at) }}</td>
                            <td class="text-end pe-3 sel-aksi">
                                @if ($cb->status === 'pending')
                                    <form action="{{ route('admin.callback.contacted', ['id' => $cb->id] + $penyaring) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success me-1"
                                                title="Tandai sudah dihubungi">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>

                                    {{-- Nomornya tidak terdaftar di WhatsApp. Terpisah dari
                                         tombol centang karena keduanya menjawab pertanyaan
                                         yang sangat berbeda: yang satu "sudah saya hubungi",
                                         yang ini "tidak akan pernah bisa dihubungi lewat
                                         nomor ini". Tanpa tombol ini admin harus memilih di
                                         antara dua kebohongan — menandainya terhubungi
                                         padahal tidak pernah tersambung, atau membiarkannya
                                         menggantung selamanya di daftar kerja. --}}
                                    <form action="{{ route('admin.callback.wa-tidak-ada', ['id' => $cb->id] + $penyaring) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary me-1"
                                                title="Nomor WhatsApp-nya tidak ditemukan">
                                            <i class="fas fa-user-slash"></i>
                                        </button>
                                    </form>
                                @else
                                    {{-- Pembatal untuk tombol centang yang salah klik. Tanpa ini
                                         satu-satunya jalan keluar adalah menghapus barisnya. --}}
                                    <form action="{{ route('admin.callback.pending', ['id' => $cb->id] + $penyaring) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary me-1"
                                                title="Batalkan tanda, kembalikan ke Pending">
                                            <i class="fas fa-rotate-left"></i>
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.callback.destroy', ['id' => $cb->id] + $penyaring) }}" method="POST"
                                      class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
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
                            {{-- Pesan kosongnya dibedakan. "Belum ada permintaan
                                 callback" saat sedang mencari terbaca seolah
                                 datanya hilang, padahal cuma tidak ada yang
                                 cocok dengan kata kuncinya. --}}
                            <td colspan="8" class="text-center py-5 text-muted">
                                @if ($cari)
                                    <i class="fas fa-magnifying-glass mb-2" style="font-size: 2rem;"></i>
                                    <p class="mb-1">Tidak ada yang cocok dengan "{{ $cari }}".</p>
                                    @if ($status)
                                        {{-- Nihilnya bisa jadi karena tabnya, bukan karena
                                             kata kuncinya. Mencari "Budi" di tab "Belum"
                                             sementara Budi sudah dihubungi memulangkan
                                             halaman kosong yang terbaca seolah datanya
                                             tidak ada sama sekali. --}}
                                        <p class="mb-0 small">
                                            Pencarian ini hanya mencakup tab
                                            <strong>{{ \App\Http\Controllers\Admin\CallbackRequestController::STATUS[$status] }}</strong>.
                                            <a href="{{ route('admin.callback.index', $dasarTab) }}">Cari di semua status</a>
                                        </p>
                                    @else
                                        <p class="mb-0 small">
                                            Coba sebagian namanya saja, atau beberapa angka terakhir nomornya.
                                        </p>
                                    @endif
                                @elseif ($status === 'pending' && $ringkasan['total'] > 0)
                                    {{-- Kosongnya tab ini kabar baik, bukan ketiadaan
                                         data — dan harus terbaca begitu.

                                         Syarat total > 0 wajib ada sejak tab ini menjadi
                                         tab bawaan: tanpa itu, panel yang datanya memang
                                         belum ada sama sekali akan menyambut dengan
                                         "semua sudah ditindaklanjuti" — kalimat yang
                                         terdengar meyakinkan dan sepenuhnya keliru. --}}
                                    <i class="fas fa-circle-check mb-2 text-success" style="font-size: 2rem;"></i>
                                    <p class="mb-0">Semua permintaan sudah ditindaklanjuti.</p>
                                @elseif ($status === 'contacted' && $ringkasan['total'] > 0)
                                    <i class="fas fa-inbox mb-2" style="font-size: 2rem;"></i>
                                    <p class="mb-0">Belum ada yang ditandai sudah dihubungi.</p>
                                @elseif ($status === 'wa_not_found' && $ringkasan['total'] > 0)
                                    <i class="fas fa-inbox mb-2" style="font-size: 2rem;"></i>
                                    <p class="mb-0">Tidak ada nomor yang ditandai tidak ditemukan.</p>
                                @else
                                    <i class="fas fa-inbox mb-2" style="font-size: 2rem;"></i>
                                    <p class="mb-0">Belum ada permintaan callback.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Pagination --}}
@if (isset($callbacks) && $callbacks->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $callbacks->links() }}
    </div>
@endif

@endsection

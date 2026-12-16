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
        'page' => request('page'),
    ]);
@endphp

<div class="card border-0 shadow-sm">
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
                            <td class="fw-semibold">{{ $cb->nama }}</td>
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
                            <td>
                                @if ($cb->status === 'pending')
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @else
                                    <span class="badge bg-success">Contacted</span>
                                @endif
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
                                    <p class="mb-0 small">
                                        Coba sebagian namanya saja, atau beberapa angka terakhir nomornya.
                                    </p>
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

@extends('layouts.admin')

@section('title', 'Skema Downline')
@section('page-title', 'Skema Downline')

@section('content')

<p class="text-muted">
    Jenis kemitraan downline beserta besar pendapatan per mahasiswa yang ia bawa.
    <br>
    <span class="small">
        <strong>Calon</strong> dihitung dari seluruh mahasiswa potensial yang didata
        downline berskema itu. <strong>Potensi</strong> adalah calon dikali nominal
        skemanya; angka hijau di bawahnya hanya dari calon yang sudah benar-benar
        mendaftar.
    </span>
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
                            {{-- type="text", bukan "number": kolom angka bawaan peramban
                                 menolak titik pemisah ribuan, sehingga "50.000" tidak
                                 bisa ditampilkan di dalamnya. inputmode="numeric" tetap
                                 memunculkan papan tombol angka di ponsel. --}}
                            <input type="text" inputmode="numeric" autocomplete="off"
                                   class="form-control @error('uang_pendapatan') is-invalid @enderror"
                                   id="uang_pendapatan" name="uang_pendapatan" data-ribuan
                                   value="{{ old('uang_pendapatan', '50.000') }}" required>
                            @error('uang_pendapatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text">Untuk setiap satu mahasiswa yang dibawa.</div>
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi" class="form-label fw-semibold">Deskripsi</label>
                        @include('admin.skema-downline.alat-teks', ['untuk' => 'deskripsi'])
                        <textarea class="form-control @error('deskripsi') is-invalid @enderror"
                                  id="deskripsi" name="deskripsi" rows="4" data-teks-kaya
                                  placeholder="Siapa yang cocok masuk skema ini, dan apa syaratnya.">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @include('admin.skema-downline.petunjuk-teks')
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
                                <th style="width: 120px;">Per Mahasiswa</th>
                                <th style="width: 130px;">Dipakai</th>
                                <th style="width: 140px;" class="text-end">Potensi</th>
                                <th style="width: 100px;">Status</th>
                                <th style="width: 100px;" class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($skemaList as $index => $skema)
                                <tr class="{{ $skema->aktif ? '' : 'table-light' }}">
                                    <td class="ps-3 text-muted d-none d-lg-table-cell">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $skema->nama }}</div>
                                        {{-- {!! !!} aman di sini: deskripsiHtml() menerjemahkan
                                             Markdown dengan html_input=escape, jadi tag HTML yang
                                             terlanjur diketik tampil sebagai teks, bukan dijalankan. --}}
                                        @if ($skema->deskripsi)
                                            <div class="small text-muted isi-markdown">
                                                {!! $skema->deskripsiHtml() !!}
                                            </div>
                                        @endif
                                    </td>
                                    <td data-label="Per mahasiswa" class="fw-semibold">
                                        {{ $skema->pendapatanRupiah() }}
                                    </td>
                                    <td data-label="Dipakai" class="small">
                                        <div>
                                            <span class="fw-semibold">{{ $skema->downlines_count }}</span> downline
                                            @if ($skema->downlines_count !== $skema->downlines_aktif_count)
                                                <span class="text-muted">({{ $skema->downlines_aktif_count }} aktif)</span>
                                            @endif
                                        </div>
                                        <div class="text-muted">
                                            <span class="fw-semibold">{{ $skema->calon_mahasiswa_count }}</span> calon
                                            @if ($skema->calon_berhasil_count > 0)
                                                &middot; {{ $skema->calon_berhasil_count }} jadi
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Potensi" class="text-end small">
                                        <div class="fw-semibold">
                                            Rp {{ number_format($skema->uang_pendapatan * $skema->calon_mahasiswa_count, 0, ',', '.') }}
                                        </div>
                                        @if ($skema->calon_berhasil_count > 0)
                                            <div class="text-success">
                                                Rp {{ number_format($skema->uang_pendapatan * $skema->calon_berhasil_count, 0, ',', '.') }} jadi
                                            </div>
                                        @endif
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
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fas fa-layer-group mb-2" style="font-size: 2rem;"></i>
                                        <p class="mb-0">Belum ada skema. Tambahkan lewat form di samping.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                        {{-- Baris total hanya berarti kalau ada lebih dari satu skema;
                             kalau cuma satu, angkanya sama persis dengan baris di atasnya
                             dan hanya menambah barisan yang harus dibaca. --}}
                        @if ($skemaList->count() > 1)
                            <tfoot class="table-light">
                                <tr class="fw-semibold">
                                    <td class="ps-3 d-none d-lg-table-cell"></td>
                                    <td>TOTAL</td>
                                    <td class="text-muted small">semua skema</td>
                                    <td data-label="Dipakai" class="small">
                                        <div>{{ $totalDownline }} downline</div>
                                        <div class="text-muted">
                                            {{ $totalCalon }} calon
                                            @if ($totalBerhasil > 0)
                                                &middot; {{ $totalBerhasil }} jadi
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Potensi" class="text-end small">
                                        <div>Rp {{ number_format($totalPotensi, 0, ',', '.') }}</div>
                                        @if ($totalBerhasil > 0)
                                            <div class="text-success">
                                                Rp {{ number_format($totalTerkonfirmasi, 0, ',', '.') }} jadi
                                            </div>
                                        @endif
                                    </td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        @endif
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
                            <input type="text" inputmode="numeric" autocomplete="off"
                                   class="form-control" data-ribuan
                                   id="pendapatan-{{ $skema->id }}" name="uang_pendapatan"
                                   value="{{ number_format($skema->uang_pendapatan, 0, ',', '.') }}" required>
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
                        @include('admin.skema-downline.alat-teks', ['untuk' => 'deskripsi-'.$skema->id])
                        <textarea class="form-control" id="deskripsi-{{ $skema->id }}"
                                  name="deskripsi" rows="4" data-teks-kaya>{{ $skema->deskripsi }}</textarea>
                        @include('admin.skema-downline.petunjuk-teks')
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

@section('styles')
<style>
    /* Deskripsi yang sudah jadi HTML tampil di dalam sel tabel yang sempit,
       jadi jarak bawaan paragraf dan daftar dirapatkan supaya barisnya tidak
       melar. Hanya di dalam .isi-markdown, agar tidak mengganggu yang lain. */
    .isi-markdown > :last-child { margin-bottom: 0; }
    .isi-markdown p { margin-bottom: 0.35rem; }
    .isi-markdown ul,
    .isi-markdown ol { margin-bottom: 0.35rem; padding-left: 1.1rem; }
</style>
@endsection

@section('scripts')
<script>
// Dua hal kecil di halaman ini:
//
//   1. Kolom nominal diberi titik pemisah ribuan sambil diketik.
//   2. Tombol B / I / daftar menyisipkan tanda Markdown ke textarea.
//
// Keduanya hanya kenyamanan. Server tetap membersihkan titik sendiri di
// SkemaDownlineController::rapikanNominal(), dan Markdown-nya tetap bisa
// diketik manual — jadi kalau berkas ini gagal termuat, formnya tetap bekerja.
document.addEventListener('DOMContentLoaded', function () {

    // ---------- 1. Pemisah ribuan ----------
    function beriTitik(angka) {
        return angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    document.querySelectorAll('[data-ribuan]').forEach(function (kolom) {
        function format() {
            // Posisi kursor dihitung dari BELAKANG, bukan dari depan: jumlah
            // titik di kiri kursor berubah setiap kali satu angka ditambah,
            // sehingga indeks dari depan membuat kursor melompat sendiri.
            const dariBelakang = kolom.value.length - kolom.selectionStart;

            const angka = kolom.value.replace(/\D/g, '');
            kolom.value = angka === '' ? '' : beriTitik(angka);

            const posisi = Math.max(0, kolom.value.length - dariBelakang);
            kolom.setSelectionRange(posisi, posisi);
        }

        kolom.addEventListener('input', format);
        format();
    });

    // ---------- 2. Tombol penulisan ----------
    const TANDA = {
        tebal: { bungkus: '**', contoh: 'teks tebal' },
        miring: { bungkus: '*', contoh: 'teks miring' },
        poin: { awalan: '- ', contoh: 'poin pertama' },
        nomor: { awalan: '1. ', contoh: 'langkah pertama' },
    };

    document.querySelectorAll('[data-teks]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const area = document.getElementById(tombol.dataset.sasaran);
            if (!area) return;

            const aturan = TANDA[tombol.dataset.teks];
            const awal = area.selectionStart;
            const akhir = area.selectionEnd;
            const terpilih = area.value.slice(awal, akhir);

            let sisipan, pilihAwal, pilihAkhir;

            if (aturan.bungkus) {
                const isi = terpilih || aturan.contoh;
                sisipan = aturan.bungkus + isi + aturan.bungkus;
                pilihAwal = awal + aturan.bungkus.length;
                pilihAkhir = pilihAwal + isi.length;
            } else {
                // Tiap baris yang terpilih diberi awalan; kalau tidak ada yang
                // terpilih, dibuatkan satu baris contoh.
                const isi = terpilih || aturan.contoh;
                sisipan = isi.split('\n').map(function (baris, i) {
                    const awalan = aturan.awalan === '1. ' ? (i + 1) + '. ' : aturan.awalan;
                    return awalan + baris;
                }).join('\n');

                // Awalan daftar hanya dikenali kalau berada di awal baris.
                const perluBarisBaru = awal > 0 && area.value[awal - 1] !== '\n';
                if (perluBarisBaru) {
                    sisipan = '\n' + sisipan;
                }

                pilihAwal = awal + sisipan.length - isi.length;
                pilihAkhir = awal + sisipan.length;
            }

            area.value = area.value.slice(0, awal) + sisipan + area.value.slice(akhir);
            area.focus();
            area.setSelectionRange(pilihAwal, pilihAkhir);
        });
    });
});
</script>
@endsection

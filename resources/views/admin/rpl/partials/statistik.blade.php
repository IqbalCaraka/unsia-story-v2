{{-- Statistik prospek Konversi Mata Kuliah: per bulan dan per prodi.

     Digambar dengan CSS biasa, tanpa pustaka grafik — sama seperti panel
     Callback, dan dengan alasan yang sama: panel ini sudah memuat puluhan
     berkas js dan css, dan batang adalah bentuk yang paling sederhana digambar
     tangan.

     Warnanya dua, biru dan jingga, dari palet yang sudah diperiksa terhadap
     latar putih kartu ini — jarak keduanya aman bagi mata yang sulit
     membedakan warna. Identitasnya tidak bergantung warna saja: ada keterangan
     di atas dan ada tabel angkanya di bawah. --}}
<style>
    .viz {
        --viz-surface: #fff;
        --viz-ink: #0b0b0b;
        --viz-ink-2: #52514e;
        --viz-muted: #898781;
        --viz-grid: #e1e0d9;
        --viz-axis: #c3c2b7;
        --viz-s1: #2a78d6;  /* Transfer S1 */
        --viz-s2: #eb6834;  /* Alih Jenjang D3 */
    }

    .viz-judul {
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--viz-muted);
    }

    /* padding-left menyediakan selokan untuk angka sumbu Y. Tanpa itu angkanya
       menindih batang pertama, dan batang pertama justru bulan terlama — yang
       paling sering jadi pembanding. */
    .viz-kolom-area {
        display: flex;
        align-items: flex-end;
        gap: 2px;
        height: 170px;
        position: relative;
        border-bottom: 1px solid var(--viz-axis);
        padding-left: 28px;
    }

    .viz-kisi {
        position: absolute;
        left: 0; right: 0;
        border-top: 1px solid var(--viz-grid);
        pointer-events: none;
    }

    .viz-kolom {
        flex: 1 1 0;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: center;
        height: 100%;
        position: relative;
        z-index: 1;
    }

    .viz-batang {
        width: 100%;
        max-width: 24px;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        height: 100%;
        gap: 2px;
    }

    .viz-potong { width: 100%; }
    .viz-potong:first-child { border-radius: 4px 4px 0 0; }

    .viz-nilai-puncak {
        position: absolute;
        top: -18px;
        font-size: .7rem;
        font-weight: 600;
        color: var(--viz-ink);
        white-space: nowrap;
    }

    .viz-sumbu-x {
        display: flex;
        gap: 2px;
        margin-top: 6px;
        padding-left: 28px;
    }

    .viz-sumbu-x > div {
        flex: 1 1 0;
        min-width: 0;
        text-align: center;
        font-size: .68rem;
        color: var(--viz-muted);
        font-variant-numeric: tabular-nums;
    }

    .viz-tick {
        position: absolute;
        left: 0;
        transform: translateY(-50%);
        font-size: .68rem;
        color: var(--viz-muted);
        font-variant-numeric: tabular-nums;
        background: var(--viz-surface);
        padding-right: 6px;
    }

    /* --- Grafik batang mendatar per prodi --- */

    .viz-baris {
        display: grid;
        grid-template-columns: 136px 1fr 44px;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .viz-baris-label {
        font-size: .75rem;
        color: var(--viz-ink-2);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .viz-jalur {
        height: 10px;
        background: #f1f3f5;
        border-radius: 5px;
        overflow: hidden;
    }

    .viz-isi {
        height: 100%;
        background: var(--viz-s1);
        border-radius: 0 4px 4px 0;
    }

    /* Baris "Tanpa hasil cocok" dibedakan abu-abu: ia bukan prodi, dan warna
       seri yang sama akan membuatnya terbaca setara dengan prodi di atasnya. */
    .viz-isi-kosong { background: var(--viz-axis); }

    .viz-baris-nilai {
        font-size: .75rem;
        font-weight: 600;
        color: var(--viz-ink);
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .viz-kunci {
        display: inline-block;
        width: 10px; height: 10px;
        border-radius: 2px;
        vertical-align: -1px;
    }
</style>

@php

    // Puncak sumbu dibulatkan ke angka bulat terdekat supaya garis bantunya
    // jatuh di angka yang enak dibaca, bukan di 7,25 atau 13,75.
    $maksBulan = collect($bulanan)->max('total') ?: 0;
    $langkah = max(1, (int) ceil($maksBulan / 4));
    $puncak = max(1, $langkah * 4);

    $maksProdi = collect($perProdi)->max('jumlah') ?: 0;

    $warnaJenis = ['pindahan' => 'var(--viz-s1)', 'alih_jenjang' => 'var(--viz-s2)'];
@endphp

{{-- Satu baris penyaring untuk SEMUA yang ada di bawahnya — ringkasan, kedua
     grafik, dan daftarnya. Penyaring yang menempel pada satu grafik saja
     membuat dua angka di halaman yang sama berbicara tentang potongan waktu
     berbeda, dan tidak ada yang memberi tahu. --}}
<div class="card border-0 shadow-sm mb-3 viz">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="viz-judul mb-0">Statistik prospek</div>

            {{-- Satu formulir untuk pencarian dan rentang tanggal sekaligus.
                 Kalau pencariannya berdiri sebagai formulir sendiri, menekan
                 Enter di kotak cari akan mengirim formulir tanpa tanggal dan
                 diam-diam membuang rentang yang sedang dipakai. --}}
            <form method="GET" action="{{ route('admin.rpl.index') }}"
                  class="d-flex align-items-center flex-wrap gap-2">
                {{-- Tab dan penyaring jenis yang sedang dibuka ikut dikirim.
                     Formulir GET hanya mengirim isiannya sendiri, jadi tanpa
                     kedua baris ini menekan "Terapkan" diam-diam mengembalikan
                     admin ke tab Semua dengan jenis apa pun. --}}
                @if ($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                @if (request('jenis'))
                    <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                @endif

                <div class="input-group input-group-sm" style="width:250px;">
                    <span class="input-group-text bg-white">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="search" class="form-control" name="cari" value="{{ $cari }}"
                           placeholder="Cari nama, email, atau nomor"
                           aria-label="Cari nama, email, atau nomor WhatsApp">
                </div>

                <div class="btn-group btn-group-sm" role="group">
                    @foreach (\App\Http\Controllers\Admin\RplLeadController::RENTANG as $nilai => $label)
                        {{-- Kata kunci dan tab ikut dibawa: menekan tombol
                             rentang saat sedang mencari seharusnya mempersempit
                             hasilnya, bukan melempar admin kembali ke daftar
                             penuh di tab yang lain. --}}
                        <a class="btn {{ ! $dari && ! $sampai && $rentang === $nilai ? 'btn-dark' : 'btn-outline-secondary' }}"
                           href="{{ route('admin.rpl.index', array_filter(['rentang' => $nilai, 'cari' => $cari, 'jenis' => request('jenis'), 'status' => $status])) }}">{{ $label }}</a>
                    @endforeach
                </div>

                <input type="date" class="form-control form-control-sm" name="dari"
                       value="{{ $dari }}" style="width:150px;" aria-label="Dari tanggal">
                <span class="text-muted small">–</span>
                <input type="date" class="form-control form-control-sm" name="sampai"
                       value="{{ $sampai }}" style="width:150px;" aria-label="Sampai tanggal">
                <button type="submit" class="btn btn-sm btn-dark">Terapkan</button>
                {{-- Membersihkan penyaring, bukan tabnya: tab adalah bagian mana
                     dari daftar yang sedang dilihat, bukan penyempitan yang
                     perlu dibatalkan. --}}
                @if ($dari || $sampai || $cari)
                    <a href="{{ route('admin.rpl.index', array_filter(['jenis' => request('jenis'), 'status' => $status])) }}"
                       class="btn btn-sm btn-outline-secondary" title="Bersihkan">
                        <i class="fas fa-xmark"></i>
                    </a>
                @endif
            </form>
        </div>

        {{-- Pencarian menyaring kartu dan kedua grafik juga, bukan cuma
             daftarnya. Itu harus dikatakan: tanpa baris ini, kartu "Prospek
             masuk: 1" setelah mencari satu nama mudah terbaca sebagai seluruh
             data ikut hilang. --}}
        @if ($cari)
            <div class="alert alert-secondary py-2 px-3 small mb-3">
                <i class="fas fa-filter me-1"></i>
                Hasil pencarian <strong>{{ $cari }}</strong> —
                {{ number_format($ringkasan['total'], 0, ',', '.') }} prospek.
                Angka dan grafik di bawah ikut disaring.
                <a href="{{ route('admin.rpl.index', array_filter(['rentang' => $rentang, 'dari' => $dari, 'sampai' => $sampai, 'jenis' => request('jenis'), 'status' => $status])) }}"
                   class="ms-1">Tampilkan semua</a>
            </div>
        @endif

        <div class="row g-2 g-md-3 mb-4">
            {{-- Pengisian dan orang ditampilkan BERDAMPINGAN, bukan salah satu
                 saja. Satu orang bisa mengisi formulir berkali-kali, jadi kedua
                 angka ini hampir selalu berbeda — dan menampilkan satu saja
                 membuat trafiknya pasti salah dibaca, entah terlalu besar entah
                 terlalu kecil. --}}
            <div class="col-6 col-md-3">
                <div class="text-muted small">Formulir diisi</div>
                <div class="fs-4 fw-bold">{{ number_format($ringkasan['total'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size:.72rem;">kali</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Orang</div>
                <div class="fs-4 fw-bold">{{ number_format($ringkasan['orang'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size:.72rem;">
                    @if ($ringkasan['orang'] > 0)
                        rata-rata {{ number_format($ringkasan['total'] / $ringkasan['orang'], 1, ',', '.') }}&times; mengisi
                    @else
                        nomor berbeda
                    @endif
                </div>
            </div>
            {{-- Sudah dan belum dichat dihitung per ORANG, sama seperti kartu di
                 sebelahnya. Angka per jenis tidak lagi dijadikan kartu: ia sudah
                 punya penyaringnya sendiri di kepala daftar, lengkap dengan
                 jumlahnya, dan grafik bulanan di bawah memecahnya per bulan. --}}
            <div class="col-6 col-md-3">
                <div class="text-muted small">Sudah dichat</div>
                <div class="fs-4 fw-bold text-success">
                    {{ number_format($ringkasan['sudah'], 0, ',', '.') }}
                </div>
                <div class="text-muted" style="font-size:.72rem;">
                    {{ $ringkasan['persen_sudah'] }}% dari seluruh orang
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Belum dichat</div>
                <div class="fs-4 fw-bold" style="color: var(--viz-s2);">
                    {{ number_format($ringkasan['belum'], 0, ',', '.') }}
                </div>
                <div class="text-muted" style="font-size:.72rem;">perlu ditindaklanjuti</div>
            </div>
        </div>

        {{-- Baris jenis yang tidak dikenali. Nol pada keadaan normal, jadi
             kartunya hanya muncul kalau memang ada yang perlu diperiksa. --}}
        @if ($ringkasan['lainnya'] > 0)
            <div class="alert alert-warning py-2 px-3 small mb-4">
                <i class="fas fa-triangle-exclamation me-1"></i>
                {{ number_format($ringkasan['lainnya'], 0, ',', '.') }} prospek jenis konversinya
                tidak dikenali — kemungkinan baris lama dari sebelum jenisnya dicatat.
                Barisnya tetap ada di daftar, hanya tidak terhitung di kedua kartu jenis.
            </div>
        @endif

        <div class="row g-4">
            {{-- Grafik 1: per bulan --}}
            <div class="col-12 col-xl-7">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div class="viz-judul">Prospek per bulan</div>
                    {{-- Keterangan warna selalu ada begitu serinya lebih dari
                         satu: warna saja tidak boleh jadi satu-satunya cara
                         mengenali seri. --}}
                    <div class="small" style="color: var(--viz-ink-2);">
                        @foreach (\App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK as $kunci => $pendek)
                            <span class="viz-kunci {{ $loop->first ? '' : 'ms-3' }}"
                                  style="background: {{ $warnaJenis[$kunci] ?? 'var(--viz-axis)' }};"></span>
                            {{ $pendek }}
                        @endforeach
                    </div>
                </div>

                @if (count($bulanan) === 0)
                    <p class="text-muted small mb-0 py-4 text-center">
                        Belum ada prospek pada rentang ini.
                    </p>
                @else
                    @php $puncakBulan = collect($bulanan)->sortByDesc('total')->first(); @endphp
                    <div class="viz-kolom-area">
                        @for ($i = 1; $i <= 4; $i++)
                            <div class="viz-kisi" style="bottom: {{ $i * 25 }}%;">
                                <span class="viz-tick">{{ $langkah * $i }}</span>
                            </div>
                        @endfor

                        @foreach ($bulanan as $b)
                            <div class="viz-kolom"
                                 title="{{ $b['label_penuh'] }}: {{ $b['total'] }} prospek @foreach (\App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK as $kunci => $pendek)({{ $pendek }}: {{ $b['per_jenis'][$kunci] }}) @endforeach">
                                {{-- Hanya bulan tertinggi yang diberi angka.
                                     Angka di atas setiap batang membuat
                                     grafiknya penuh tulisan dan justru tidak
                                     terbaca; sisanya ada di kisi dan di tabel
                                     angka di bawah. --}}
                                @if ($b['total'] > 0 && $b['kunci'] === $puncakBulan['kunci'])
                                    <span class="viz-nilai-puncak">{{ $b['total'] }}</span>
                                @endif

                                <div class="viz-batang">
                                    @foreach (\App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK as $kunci => $pendek)
                                        @if ($b['per_jenis'][$kunci] > 0)
                                            <div class="viz-potong"
                                                 style="height: {{ $b['per_jenis'][$kunci] / $puncak * 100 }}%; background: {{ $warnaJenis[$kunci] ?? 'var(--viz-axis)' }};"></div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="viz-sumbu-x">
                        @foreach ($bulanan as $i => $b)
                            <div>
                                {{ $b['label'] }}
                                {{-- Tahun ditulis hanya saat berganti, supaya
                                     pergantian tahun terlihat tanpa mengulang
                                     angka yang sama dua belas kali. --}}
                                @if ($i === 0 || $b['tahun'] !== $bulanan[$i - 1]['tahun'])
                                    <div style="font-size:.62rem;">{{ $b['tahun'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Grafik 2: sebaran prodi hasil pencocokan. Satu seri, jadi tidak
                 perlu keterangan warna — judulnya sudah menyebut apa yang
                 digambar. --}}
            <div class="col-12 col-xl-5">
                <div class="viz-judul mb-3">Prodi hasil pencocokan teratas</div>

                @if (count($perProdi) === 0)
                    <p class="text-muted small mb-0 py-4 text-center">
                        Belum ada prospek pada rentang ini.
                    </p>
                @else
                    @foreach ($perProdi as $p)
                        <div class="viz-baris" title="{{ $p['label'] }}: {{ $p['jumlah'] }} prospek">
                            <div class="viz-baris-label">{{ $p['label'] }}</div>
                            <div class="viz-jalur">
                                <div class="viz-isi {{ $p['tanpa_hasil'] ? 'viz-isi-kosong' : '' }}"
                                     style="width: {{ $maksProdi > 0 ? $p['jumlah'] / $maksProdi * 100 : 0 }}%;"></div>
                            </div>
                            <div class="viz-baris-nilai">{{ $p['jumlah'] }}</div>
                        </div>
                    @endforeach

                    <p class="text-muted mb-0" style="font-size:.72rem;">
                        Prodi yang paling cocok menurut mata kuliah yang diisi pengunjung.
                        Panjang batang dibandingkan terhadap prodi paling ramai
                        ({{ $maksProdi }} prospek), bukan terhadap total.
                    </p>
                @endif
            </div>
        </div>

        {{-- Tabel angka. Grafik boleh dibaca sekilas; angka pastinya harus
             selalu bisa diambil tanpa menebak panjang batang atau menunggu
             tooltip muncul. --}}
        @if (count($bulanan) > 0)
            <details class="mt-4">
                <summary class="small text-muted" style="cursor:pointer;">
                    Lihat angkanya dalam tabel
                </summary>
                <div class="table-responsive mt-2">
                    <table class="table table-sm align-middle mb-0" style="font-variant-numeric: tabular-nums;">
                        <thead class="table-light">
                            <tr>
                                <th>Bulan</th>
                                @foreach (\App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK as $pendek)
                                    <th class="text-end">{{ $pendek }}</th>
                                @endforeach
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bulanan as $b)
                                <tr>
                                    <td>{{ $b['label_penuh'] }}</td>
                                    @foreach (\App\Http\Controllers\Admin\RplLeadController::JENIS_PENDEK as $kunci => $pendek)
                                        <td class="text-end">{{ $b['per_jenis'][$kunci] }}</td>
                                    @endforeach
                                    <td class="text-end fw-semibold">{{ $b['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </div>
</div>

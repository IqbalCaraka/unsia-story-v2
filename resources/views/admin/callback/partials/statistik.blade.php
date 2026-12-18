{{-- Statistik permintaan callback: per bulan dan per rentang waktu.

     Digambar dengan CSS biasa, tanpa pustaka grafik. Panel ini sudah memuat
     22 berkas js dan css; menambah satu pustaka lagi demi dua grafik batang
     tidak sebanding, dan batang adalah bentuk yang paling sederhana digambar
     tangan — tinggi sebanding nilai, selesai.

     Warnanya dua, biru dan jingga, dari palet yang sudah diperiksa terhadap
     latar putih kartu ini: jarak keduanya aman bagi mata yang sulit
     membedakan warna (ΔE 24,7 protan). Identitasnya tidak bergantung warna
     saja — ada keterangan di atas dan ada tabel angkanya di bawah.

     Mode gelap sengaja tidak dibuat: panel admin ini seluruhnya terang, dan
     grafik gelap di atas kartu putih justru lebih buruk daripada tidak ada. --}}
<style>
    .viz {
        --viz-surface: #fff;
        --viz-ink: #0b0b0b;
        --viz-ink-2: #52514e;
        --viz-muted: #898781;
        --viz-grid: #e1e0d9;
        --viz-axis: #c3c2b7;
        --viz-s1: #2a78d6;  /* sudah dihubungi */
        --viz-s2: #eb6834;  /* belum dihubungi */
        /* WA tidak ditemukan. Sengaja ABU-ABU, bukan warna ketiga yang setara:
           ia bukan tahap dalam proses menghubungi melainkan permintaan yang
           keluar dari proses itu sama sekali. Abu tak berwarna juga aman
           dibedakan dari biru maupun jingga pada segala jenis buta warna,
           tanpa perlu menambah hue baru yang harus diperiksa lagi. */
        --viz-s3: #6b7280;
    }

    .viz-judul {
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--viz-muted);
    }

    /* --- Grafik batang per bulan --- */

    /* padding-left menyediakan selokan untuk angka sumbu Y. Tanpa itu
       angkanya menindih batang pertama, dan batang pertama justru bulan
       terlama — yang paling sering jadi pembanding. */
    .viz-kolom-area {
        display: flex;
        align-items: flex-end;
        gap: 2px;              /* jarak permukaan antar batang bertetangga */
        height: 170px;
        position: relative;
        border-bottom: 1px solid var(--viz-axis);
        padding-left: 28px;
    }

    /* Garis bantu horizontal. Satu warna selangkah dari permukaan, satu
       piksel, dan TIDAK putus-putus — garis putus terbaca sebagai ambang
       batas, padahal ini cuma kisi. */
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

    /* Maksimal 24px, dan tidak pernah memenuhi slotnya — sisa ruang di kiri
       kanan batang itu bagian dari rancangannya, bukan kelalaian. */
    .viz-batang {
        width: 100%;
        max-width: 24px;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        height: 100%;
        gap: 2px;              /* jarak permukaan antar dua potongan tumpukan */
    }

    .viz-potong { width: 100%; }

    /* Sudut membulat hanya di ujung data; pangkalnya tetap siku di garis
       dasar. */
    .viz-potong:first-child { border-radius: 4px 4px 0 0; }

    .viz-nilai-puncak {
        position: absolute;
        top: -18px;
        font-size: .7rem;
        font-weight: 600;
        color: var(--viz-ink);
        white-space: nowrap;
    }

    /* Selokannya harus sama dengan area grafik, kalau tidak nama bulannya
       bergeser satu kolom dari batangnya. */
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

    /* --- Grafik batang mendatar per rentang waktu --- */

    .viz-baris {
        display: grid;
        grid-template-columns: 92px 1fr 44px;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .viz-baris-label {
        font-size: .75rem;
        color: var(--viz-ink-2);
        font-variant-numeric: tabular-nums;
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

    $maksWaktu = collect($perWaktu)->max('jumlah') ?: 0;
@endphp

{{-- Satu baris penyaring untuk SEMUA yang ada di bawahnya — ringkasan, kedua
     grafik, dan daftarnya. Penyaring yang menempel pada satu grafik saja
     membuat dua angka di halaman yang sama berbicara tentang potongan waktu
     berbeda, dan tidak ada yang memberi tahu. --}}
<div class="card border-0 shadow-sm mb-3 viz">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="viz-judul mb-0">Statistik permintaan</div>

            {{-- Satu formulir untuk pencarian dan rentang tanggal sekaligus.
                 Kalau pencariannya berdiri sebagai formulir sendiri, menekan
                 Enter di kotak cari akan mengirim formulir tanpa tanggal dan
                 diam-diam membuang rentang yang sedang dipakai. --}}
            <form method="GET" action="{{ route('admin.callback.index') }}"
                  class="d-flex align-items-center flex-wrap gap-2">
                {{-- Tab yang sedang dibuka ikut dikirim. Formulir GET hanya
                     mengirim isiannya sendiri, jadi tanpa baris ini menekan
                     "Terapkan" diam-diam mengembalikan admin ke tab Semua. --}}
                {{-- SELALU dikirim, termasuk saat tab "Semua" sedang dibuka.
                     Tanpa parameter, panel ini membuka tab kerja — jadi
                     menghilangkannya di sini sama saja dengan memindahkan admin
                     ke tab lain setiap kali ia menekan "Terapkan". --}}
                <input type="hidden" name="status"
                       value="{{ $status ?? \App\Http\Controllers\Admin\CallbackRequestController::SEMUA }}">

                <div class="input-group input-group-sm" style="width:250px;">
                    <span class="input-group-text bg-white">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="search" class="form-control" name="cari" value="{{ $cari }}"
                           placeholder="Cari nama, nomor, atau email"
                           aria-label="Cari nama, nomor telepon, atau email">
                </div>

                <div class="btn-group btn-group-sm" role="group">
                    @foreach (\App\Http\Controllers\Admin\CallbackRequestController::RENTANG as $nilai => $label)
                        {{-- Kata kunci dan tab ikut dibawa: menekan tombol
                             rentang saat sedang mencari seharusnya mempersempit
                             hasilnya, bukan melempar admin kembali ke daftar
                             penuh di tab yang lain. --}}
                        <a class="btn {{ ! $dari && ! $sampai && $rentang === $nilai ? 'btn-dark' : 'btn-outline-secondary' }}"
                           href="{{ route('admin.callback.index', array_filter(['rentang' => $nilai, 'cari' => $cari, 'status' => $status ?? \App\Http\Controllers\Admin\CallbackRequestController::SEMUA])) }}">{{ $label }}</a>
                    @endforeach
                </div>

                <input type="date" class="form-control form-control-sm" name="dari"
                       value="{{ $dari }}" style="width:150px;" aria-label="Dari tanggal">
                <span class="text-muted small">–</span>
                <input type="date" class="form-control form-control-sm" name="sampai"
                       value="{{ $sampai }}" style="width:150px;" aria-label="Sampai tanggal">
                <button type="submit" class="btn btn-sm btn-dark">Terapkan</button>
                {{-- Membersihkan penyaring, bukan tabnya: tab adalah bagian
                     mana dari daftar yang sedang dilihat, bukan penyempitan
                     yang perlu dibatalkan. Admin yang sedang menelusuri yang
                     belum ditindaklanjuti tetap di sana. --}}
                @if ($dari || $sampai || $cari)
                    <a href="{{ route('admin.callback.index', array_filter(['status' => $status ?? \App\Http\Controllers\Admin\CallbackRequestController::SEMUA])) }}"
                       class="btn btn-sm btn-outline-secondary" title="Bersihkan">
                        <i class="fas fa-xmark"></i>
                    </a>
                @endif
            </form>
        </div>

        {{-- Pencarian menyaring kartu dan kedua grafik juga, bukan cuma
             daftarnya. Itu harus dikatakan: tanpa baris ini, kartu "Permintaan
             masuk: 1" setelah mencari satu nama mudah terbaca sebagai seluruh
             data ikut hilang. --}}
        @if ($cari)
            <div class="alert alert-secondary py-2 px-3 small mb-3">
                <i class="fas fa-filter me-1"></i>
                Hasil pencarian <strong>{{ $cari }}</strong> —
                {{ number_format($ringkasan['total'], 0, ',', '.') }} permintaan.
                Angka dan grafik di bawah ikut disaring.
                <a href="{{ route('admin.callback.index', array_filter(['rentang' => $rentang, 'dari' => $dari, 'sampai' => $sampai, 'status' => $status ?? \App\Http\Controllers\Admin\CallbackRequestController::SEMUA])) }}"
                   class="ms-1">Tampilkan semua</a>
            </div>
        @endif

        {{-- Ringkasan. Angka tunggal memang bukan grafik — dan tidak perlu
             dijadikan grafik. --}}
        <div class="row g-2 g-md-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="text-muted small">Permintaan masuk</div>
                <div class="fs-4 fw-bold">{{ number_format($ringkasan['total'], 0, ',', '.') }}</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Sudah dihubungi</div>
                <div class="fs-4 fw-bold" style="color: var(--viz-s1);">
                    {{ number_format($ringkasan['sudah'], 0, ',', '.') }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">Belum dihubungi</div>
                <div class="fs-4 fw-bold" style="color: var(--viz-s2);">
                    {{ number_format($ringkasan['belum'], 0, ',', '.') }}
                </div>
                <div class="text-muted" style="font-size:.72rem;">perlu ditindaklanjuti</div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-muted small">WA tidak ditemukan</div>
                <div class="fs-4 fw-bold" style="color: var(--viz-s3);">
                    {{ number_format($ringkasan['wa_tidak_ada'], 0, ',', '.') }}
                </div>
                <div class="text-muted" style="font-size:.72rem;">tidak bisa dihubungi</div>
            </div>
        </div>

        {{-- Persentasenya dipisah ke barisnya sendiri, dengan penyebut yang
             DISEBUTKAN. Nomor yang tidak terdaftar di WhatsApp sengaja tidak
             ikut dihitung: ia bukan kegagalan menghubungi melainkan nomor yang
             memang tidak pernah bisa dihubungi, dan memasukkannya ke penyebut
             menahan angka ini di bawah tanpa sebab yang bisa diperbaiki.

             Penyebutnya ditulis apa adanya supaya tidak ada yang perlu menebak
             angka ini dibandingkan terhadap apa. --}}
        <div class="d-flex align-items-baseline gap-2 mb-4">
            <span class="viz-judul">Terhubungi</span>
            <span class="fs-5 fw-bold">{{ $ringkasan['persen_sudah'] }}%</span>
            <span class="text-muted small">
                {{ number_format($ringkasan['sudah'], 0, ',', '.') }}
                dari {{ number_format($ringkasan['bisa_dihubungi'], 0, ',', '.') }}
                permintaan yang nomornya ditemukan
                @if ($ringkasan['wa_tidak_ada'] > 0)
                    &mdash; {{ number_format($ringkasan['wa_tidak_ada'], 0, ',', '.') }}
                    nomor tidak ditemukan dan tidak ikut dihitung
                @endif
            </span>
        </div>

        <div class="row g-4">
            {{-- Grafik 1: per bulan --}}
            <div class="col-12 col-xl-7">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div class="viz-judul">Permintaan per bulan</div>
                    {{-- Keterangan warna selalu ada begitu serinya lebih dari
                         satu: warna saja tidak boleh jadi satu-satunya cara
                         mengenali seri. --}}
                    <div class="small" style="color: var(--viz-ink-2);">
                        <span class="viz-kunci" style="background: var(--viz-s1);"></span>
                        Sudah dihubungi
                        <span class="viz-kunci ms-3" style="background: var(--viz-s2);"></span>
                        Belum
                        <span class="viz-kunci ms-3" style="background: var(--viz-s3);"></span>
                        WA tidak ada
                    </div>
                </div>

                @if (count($bulanan) === 0)
                    <p class="text-muted small mb-0 py-4 text-center">
                        Belum ada permintaan pada rentang ini.
                    </p>
                @else
                    @php($puncakBulan = collect($bulanan)->sortByDesc('total')->first())
                    <div class="viz-kolom-area">
                        @for ($i = 1; $i <= 4; $i++)
                            <div class="viz-kisi" style="bottom: {{ $i * 25 }}%;">
                                <span class="viz-tick">{{ $langkah * $i }}</span>
                            </div>
                        @endfor

                        @foreach ($bulanan as $b)
                            <div class="viz-kolom"
                                 title="{{ $b['label_penuh'] }}: {{ $b['total'] }} permintaan ({{ $b['sudah'] }} sudah dihubungi, {{ $b['belum'] }} belum, {{ $b['wa_tidak_ada'] }} WA tidak ditemukan)">
                                {{-- Hanya bulan tertinggi yang diberi angka.
                                     Angka di atas setiap batang membuat
                                     grafiknya penuh tulisan dan justru tidak
                                     terbaca; sisanya ada di kisi dan di tabel
                                     angka di bawah. --}}
                                @if ($b['total'] > 0 && $b['kunci'] === $puncakBulan['kunci'])
                                    <span class="viz-nilai-puncak">{{ $b['total'] }}</span>
                                @endif

                                <div class="viz-batang">
                                    @if ($b['sudah'] > 0)
                                        <div class="viz-potong"
                                             style="height: {{ $b['sudah'] / $puncak * 100 }}%; background: var(--viz-s1);"></div>
                                    @endif
                                    @if ($b['belum'] > 0)
                                        <div class="viz-potong"
                                             style="height: {{ $b['belum'] / $puncak * 100 }}%; background: var(--viz-s2);"></div>
                                    @endif
                                    @if ($b['wa_tidak_ada'] > 0)
                                        <div class="viz-potong"
                                             style="height: {{ $b['wa_tidak_ada'] / $puncak * 100 }}%; background: var(--viz-s3);"></div>
                                    @endif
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

            {{-- Grafik 2: sebaran rentang waktu. Satu seri, jadi tidak perlu
                 keterangan warna — judulnya sudah menyebut apa yang digambar. --}}
            <div class="col-12 col-xl-5">
                <div class="viz-judul mb-3">Rentang waktu yang diminta</div>

                @foreach ($perWaktu as $w)
                    <div class="viz-baris"
                         title="{{ $w['label'] }}: {{ $w['jumlah'] }} permintaan">
                        <div class="viz-baris-label">{{ $w['label'] }}</div>
                        <div class="viz-jalur">
                            <div class="viz-isi"
                                 style="width: {{ $maksWaktu > 0 ? $w['jumlah'] / $maksWaktu * 100 : 0 }}%;"></div>
                        </div>
                        <div class="viz-baris-nilai">{{ $w['jumlah'] }}</div>
                    </div>
                @endforeach

                <p class="text-muted mb-0" style="font-size:.72rem;">
                    Panjang batang dibandingkan terhadap rentang paling ramai
                    ({{ $maksWaktu }} permintaan), bukan terhadap total.
                </p>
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
                                <th class="text-end">Sudah dihubungi</th>
                                <th class="text-end">Belum</th>
                                <th class="text-end">WA tidak ada</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bulanan as $b)
                                <tr>
                                    <td>{{ $b['label_penuh'] }}</td>
                                    <td class="text-end">{{ $b['sudah'] }}</td>
                                    <td class="text-end">{{ $b['belum'] }}</td>
                                    <td class="text-end">{{ $b['wa_tidak_ada'] }}</td>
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

@extends('layouts.admin')

@section('title', 'Notifikasi Telegram')
@section('page-title', 'Notifikasi Telegram')

@section('content')
@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $kunci => $warna)
    @if (session($kunci))
        <div class="alert alert-{{ $warna }} alert-dismissible fade show">
            {{ session($kunci) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach

@php
    // Status webhook dibaca langsung dari Telegram, bukan dari catatan sendiri.
    // Catatan sendiri hanya tahu apa yang PERNAH dipasang; yang menentukan
    // notifikasi sampai atau tidak adalah apa yang Telegram pegang sekarang.
    $urlTerpasang = $webhook['url'] ?? '';
    $webhookCocok = $urlTerpasang !== '' && $urlTerpasang === $urlWebhook;
    $galatWebhook = $webhook['last_error_message'] ?? null;
    $namaBot = $bot['username'] ?? null;
@endphp

<div class="row g-4">
    <div class="col-lg-7">

        {{-- ---------------------------------------------------------------
             Kesiapan
        ---------------------------------------------------------------- --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Kesiapan</h5>

                <ul class="list-unstyled mb-0">
                    <li class="d-flex gap-2 mb-2">
                        @if ($adaToken && $namaBot)
                            <i class="fas fa-circle-check text-success mt-1"></i>
                            <div>
                                <strong>Token bot terpasang.</strong>
                                Bot: <a href="https://t.me/{{ $namaBot }}" target="_blank"
                                        rel="noopener">&commat;{{ $namaBot }}</a>
                            </div>
                        @elseif ($adaToken)
                            {{-- Token ada di .env, tetapi Telegram tidak menjawab.
                                 Dibedakan dari "token belum diisi" karena yang perlu
                                 diperiksa sama sekali berbeda — dan tanpa pembedaan
                                 ini halaman tampak sehat sementara tidak ada satu pun
                                 notifikasi yang bisa keluar. --}}
                            <i class="fas fa-circle-xmark text-danger mt-1"></i>
                            <div>
                                <strong>Tidak bisa menghubungi Telegram.</strong>
                                Token sudah ada di <code>.env</code>, tetapi Telegram tidak
                                menjawab. Selama ini belum beres, <strong>tidak ada notifikasi
                                yang bisa terkirim</strong>.
                                <div class="small mt-2">Tiga sebab yang mungkin:</div>
                                <ol class="small mb-0 ps-3">
                                    <li>
                                        <code>bootstrap/cache/config.php</code> belum dihapus
                                        sesudah token ditambahkan, jadi yang terbaca masih
                                        pengaturan lama.
                                    </li>
                                    <li>Tokennya salah salin &mdash; ada spasi atau terpotong.</li>
                                    <li>
                                        Server ini diblokir keluar ke <code>api.telegram.org</code>.
                                        Kalau ini sebabnya, hubungi penyedia hosting.
                                    </li>
                                </ol>
                                <div class="small mt-2 text-muted">
                                    Alasan persisnya ada di <code>storage/logs/laravel.log</code>,
                                    baris paling bawah.
                                </div>
                            </div>
                        @else
                            <i class="fas fa-circle-xmark text-danger mt-1"></i>
                            <div>
                                <strong>Token bot belum diisi.</strong>
                                Tambahkan <code>TELEGRAM_BOT_TOKEN</code> di berkas <code>.env</code>,
                                lalu hapus <code>bootstrap/cache/config.php</code>.
                            </div>
                        @endif
                    </li>

                    <li class="d-flex gap-2 mb-2">
                        @if ($aktif && $adaToken)
                            <i class="fas fa-circle-check text-success mt-1"></i>
                            <div><strong>Pengiriman menyala.</strong></div>
                        @elseif ($aktif)
                            {{-- "Pengiriman menyala" tepat di bawah "token belum diisi"
                                 terbaca kontradiktif, dan yang dipercaya pembacanya
                                 adalah baris hijaunya. Saklar ini memang menyala, tetapi
                                 tanpa token ia tidak menyalakan apa pun. --}}
                            <i class="fas fa-circle-minus text-muted mt-1"></i>
                            <div class="text-muted">
                                <strong>Saklar pengiriman menyala</strong>, tetapi belum
                                berpengaruh selama tokennya belum ada.
                            </div>
                        @else
                            <i class="fas fa-circle-pause text-warning mt-1"></i>
                            <div>
                                <strong>Pengiriman dimatikan</strong> lewat
                                <code>TELEGRAM_AKTIF=false</code>. Grup penerimanya tetap tersimpan.
                            </div>
                        @endif
                    </li>

                    <li class="d-flex gap-2 mb-2">
                        @if ($webhookCocok)
                            <i class="fas fa-circle-check text-success mt-1"></i>
                            <div>
                                <strong>Webhook terpasang.</strong>
                                Tombol dan perintah di Telegram bisa dipakai.
                            </div>
                        @elseif ($urlTerpasang !== '')
                            <i class="fas fa-triangle-exclamation text-warning mt-1"></i>
                            <div>
                                <strong>Webhook menunjuk alamat lain.</strong>
                                Sekarang: <code class="small">{{ $urlTerpasang }}</code>.
                                Tekan &ldquo;Pasang ulang webhook&rdquo; di bawah.
                            </div>
                        @elseif ($adaToken)
                            <i class="fas fa-circle-xmark text-danger mt-1"></i>
                            <div>
                                <strong>Webhook belum terpasang.</strong>
                                Tanpa ini bot tidak akan tahu kalau dimasukkan ke grup,
                                dan tombolnya tidak akan menjawab.
                            </div>
                        @else
                            <i class="fas fa-circle-minus text-muted mt-1"></i>
                            <div class="text-muted">
                                <strong>Webhook belum terpasang.</strong>
                                Belum bisa dipasang selama tokennya belum ada.
                            </div>
                        @endif
                    </li>

                    <li class="d-flex gap-2">
                        @if ($grupAktif)
                            <i class="fas fa-circle-check text-success mt-1"></i>
                            <div>
                                <strong>Grup penerima aktif:</strong> {{ $grupAktif->label() }}
                            </div>
                        @elseif (count($menunggu) > 0)
                            <i class="fas fa-triangle-exclamation text-warning mt-1"></i>
                            <div>
                                <strong>{{ count($menunggu) }} grup menunggu persetujuan Anda</strong>
                                di bawah. Belum ada notifikasi yang bisa dikirim sebelum
                                salah satunya disetujui.
                            </div>
                        @else
                            <i class="fas fa-circle-xmark text-danger mt-1"></i>
                            <div>
                                <strong>Belum ada grup penerima.</strong>
                                Ikuti langkah di sebelah kanan.
                            </div>
                        @endif
                    </li>
                </ul>

                @if ($galatWebhook)
                    <div class="alert alert-warning small mt-3 mb-0">
                        <strong>Galat terakhir dari Telegram:</strong> {{ $galatWebhook }}
                        @if (isset($webhook['last_error_date']))
                            <div class="text-muted mt-1">
                                {{ \Illuminate\Support\Carbon::createFromTimestamp($webhook['last_error_date'])
                                    ->timezone(config('waktu.zona', 'Asia/Jakarta'))
                                    ->locale(config('waktu.lokal', 'id'))
                                    ->translatedFormat('d M Y, H.i') }} WIB
                            </div>
                        @endif
                    </div>
                @endif

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <form action="{{ route('admin.telegram.pasang-webhook') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-gold btn-sm" @disabled(! $adaToken)>
                            <i class="fas fa-link me-1"></i>
                            {{ $urlTerpasang !== '' ? 'Pasang ulang webhook' : 'Pasang webhook' }}
                        </button>
                    </form>

                    <form action="{{ route('admin.telegram.tes') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm"
                                @disabled(! $siap || ! $grupAktif)>
                            <i class="fas fa-paper-plane me-1"></i> Kirim pesan uji
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- ---------------------------------------------------------------
             Grup menunggu persetujuan
        ---------------------------------------------------------------- --}}
        @if (count($menunggu) > 0)
            <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #f0c040 !important;">
                <div class="card-body">
                    <h5 class="fw-bold mb-1">Menunggu persetujuan</h5>
                    <p class="text-muted small mb-3">
                        Grup di bawah ini sudah menambahkan botnya, tetapi <strong>belum
                        menerima apa pun</strong>. Setujui hanya grup yang Anda kenali
                        &mdash; siapa pun bisa menambahkan bot ini ke grupnya sendiri.
                    </p>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                                @foreach ($menunggu as $g)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $g->judul ?: '(tanpa judul)' }}</div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                ID {{ $g->chat_id }}
                                            </div>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form action="{{ route('admin.telegram.setujui', $g) }}"
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Setujui grup ini? Semua anggotanya akan bisa membaca nama dan nomor telepon seluruh prospek.')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-gold btn-sm">
                                                    <i class="fas fa-check me-1"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.telegram.hapus', $g) }}"
                                                  method="POST" class="d-inline"
                                                  onsubmit="return confirm('Buang grup ini dari daftar?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    Buang
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- ---------------------------------------------------------------
             Grup aktif
        ---------------------------------------------------------------- --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Grup penerima</h5>
                <p class="text-muted small mb-3">
                    Hanya satu grup yang bisa aktif. Grup lain yang menambahkan botnya
                    akan ditolak dan botnya keluar sendiri.
                </p>

                @if (! $grupAktif)
                    <div class="alert alert-secondary mb-0">
                        Belum ada grup yang disetujui.
                    </div>
                @else
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                        <div>
                            <div class="fw-semibold">{{ $grupAktif->judul ?: '(tanpa judul)' }}</div>
                            <div class="text-muted" style="font-size: 11px;">
                                ID {{ $grupAktif->chat_id }}
                            </div>
                            <div class="small mt-2">
                                @if ($grupAktif->terakhir_kirim_pada)
                                    Kirim terakhir:
                                    {{ $grupAktif->terakhir_kirim_pada
                                        ->timezone(config('waktu.zona', 'Asia/Jakarta'))
                                        ->locale(config('waktu.lokal', 'id'))
                                        ->translatedFormat('d M Y, H.i') }}
                                    @if ($grupAktif->galat_terakhir)
                                        <div class="text-danger" style="font-size: 11px;">
                                            {{ $grupAktif->galat_terakhir }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">Belum pernah dikirimi.</span>
                                @endif
                            </div>
                        </div>

                        <form action="{{ route('admin.telegram.hapus', $grupAktif) }}" method="POST"
                              onsubmit="return confirm('Cabut grup ini? Notifikasi berhenti sampai ada grup lain yang disetujui.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                Cabut
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- -------------------------------------------------------------------
         Cara memasang
    -------------------------------------------------------------------- --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h6 class="fw-bold mb-2">Cara memasang ke grup</h6>

                {{-- Keterangan ini ada karena cara yang paling masuk akal — menempel
                     link undangan grup — justru satu-satunya yang tidak bekerja, dan
                     orang akan mencobanya lebih dulu. --}}
                <div class="alert alert-warning small">
                    <strong>Bot tidak bisa masuk lewat link undangan.</strong>
                    Link <code>t.me/+...</code> hanya berlaku untuk orang. Bot harus
                    <strong>ditambahkan</strong> dari daftar anggota grup.
                </div>

                <ol class="small ps-3 mb-3">
                    <li class="mb-2">
                        Pastikan <strong>Webhook terpasang</strong> dulu (lihat kartu Kesiapan).
                        Tanpa itu bot tidak akan tahu kalau dimasukkan ke grup.
                    </li>
                    <li class="mb-2">
                        Buka grupnya di Telegram &rarr; ketuk nama grup &rarr;
                        <strong>Add Members</strong>.
                    </li>
                    <li class="mb-2">
                        Cari
                        @if ($namaBot)
                            <code>{{ '@'.$namaBot }}</code>
                        @else
                            <span class="text-muted">(nama bot muncul di sini setelah token terisi)</span>
                        @endif
                        lalu tambahkan.
                    </li>
                    <li class="mb-2">
                        Bot mengirim pesan bahwa grup itu <strong>menunggu persetujuan</strong>,
                        dan grupnya muncul di halaman ini.
                    </li>
                    <li>
                        Tekan <strong>Setujui</strong> di sini. Mulai saat itu setiap
                        permintaan callback baru masuk ke grup tersebut.
                    </li>
                </ol>

                <div class="alert alert-danger small mb-0">
                    <strong>Semua anggota grup dapat akses penuh.</strong>
                    Mereka bisa membaca nama dan nomor telepon seluruh prospek lewat
                    <code>/belum</code>, dan menekan tombol &ldquo;Sudah dihubungi&rdquo;.
                    Jaga daftar anggotanya seperti Anda menjaga akses panel ini.
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-2">Perintah di grup</h6>
                <dl class="small mb-0">
                    <dt><code>/belum</code></dt>
                    <dd class="text-muted">
                        Berapa yang belum ditindaklanjuti, lalu kartu untuk
                        {{ config('telegram.maks_daftar', 10) }} yang terlama &mdash; lengkap
                        dengan tombolnya.
                        @if ($belum > 0)
                            <span class="d-block mt-1">Sekarang ada <strong>{{ $belum }}</strong>.</span>
                        @endif
                    </dd>

                    <dt><code>/status</code></dt>
                    <dd class="text-muted">Grup itu sudah disetujui atau belum.</dd>

                    <dt class="mt-2">Tombol pada tiap notifikasi</dt>
                    <dd class="text-muted mb-0">
                        <span class="d-block">💬 Chat WhatsApp &mdash; langsung membuka WhatsApp ke nomornya.</span>
                        <span class="d-block">✅ Sudah dihubungi &mdash; menandai di panel sekaligus.</span>
                        <span class="d-block">⚠️ WA tidak ada &mdash; untuk nomor yang tidak terdaftar di WhatsApp.</span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection

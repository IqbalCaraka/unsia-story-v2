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
                                <code>TELEGRAM_AKTIF=false</code>. Daftar penerima tetap tersimpan.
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
                                Notifikasi tetap terkirim, tetapi tombol dan perintah
                                <code>/belum</code> belum akan menjawab.
                            </div>
                        @else
                            {{-- Tanpa token, "notifikasi tetap terkirim" tidak benar:
                                 tidak ada yang terkirim sama sekali. Kalimat yang
                                 menenangkan di tengah keadaan yang belum jalan membuat
                                 orang berhenti mencari sebabnya. --}}
                            <i class="fas fa-circle-minus text-muted mt-1"></i>
                            <div class="text-muted">
                                <strong>Webhook belum terpasang.</strong>
                                Belum bisa dipasang selama tokennya belum ada.
                            </div>
                        @endif
                    </li>

                    @php
                        // Yang dihitung hanya yang BISA dikirimi: aktif dan sudah
                        // punya chat id. Nomor yang baru didaftarkan belum bisa
                        // dikirimi apa pun, dan menghitungnya sebagai penerima
                        // membuat halaman ini melaporkan kesiapan yang tidak ada.
                        $siapKirim = $penerima->where('aktif', true)->filter->terkonfirmasi();
                        $menunggu = $penerima->filter(fn ($p) => ! $p->terkonfirmasi());
                    @endphp

                    <li class="d-flex gap-2">
                        @if ($siapKirim->count() > 0)
                            <i class="fas fa-circle-check text-success mt-1"></i>
                            <div>
                                <strong>{{ $siapKirim->count() }} penerima siap dikirimi.</strong>
                                @if ($menunggu->count() > 0)
                                    {{ $menunggu->count() }} lagi menunggu konfirmasi dari orangnya.
                                @endif
                            </div>
                        @elseif ($menunggu->count() > 0)
                            <i class="fas fa-triangle-exclamation text-warning mt-1"></i>
                            <div>
                                <strong>{{ $menunggu->count() }} nomor menunggu konfirmasi.</strong>
                                Belum ada yang bisa dikirimi &mdash; orangnya harus menekan
                                &ldquo;Bagikan nomor saya&rdquo; di bot lebih dulu.
                            </div>
                        @else
                            <i class="fas fa-circle-xmark text-danger mt-1"></i>
                            <div>
                                <strong>Belum ada nomor yang didaftarkan.</strong>
                                Isi formulir di bawah.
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
                        <button type="submit" class="btn btn-outline-secondary btn-sm" @disabled(! $siap)>
                            <i class="fas fa-paper-plane me-1"></i> Kirim pesan uji
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- ---------------------------------------------------------------
             Daftar penerima
        ---------------------------------------------------------------- --}}
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold mb-1">Nomor yang berhak</h5>
                <p class="text-muted small mb-3">
                    Hanya nomor di daftar ini yang bisa menerima notifikasi. Nomor lain
                    ditolak botnya, sekalipun orangnya menemukan alamat botnya.
                </p>

                {{-- Formulir tambah. Nomornya belum bisa dikirimi apa pun saat
                     didaftarkan — yang dicatat di sini hanya haknya. --}}
                <form action="{{ route('admin.telegram.tambah') }}" method="POST"
                      class="row g-2 align-items-start mb-4">
                    @csrf
                    <div class="col-sm-5">
                        <input type="text" name="nama" value="{{ old('nama') }}"
                               class="form-control form-control-sm @error('nama') is-invalid @enderror"
                               placeholder="Nama" maxlength="100" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-4">
                        {{-- inputmode numeric memunculkan papan tuts angka di ponsel.
                             Huruf tetap diterima lalu dibuang saat dibakukan: menolak
                             "+62 812-3456" karena ada tanda baca hanya membuat orang
                             menebak-nebak bentuk yang diminta. --}}
                        <input type="text" name="nomor" value="{{ old('nomor') }}"
                               inputmode="numeric"
                               class="form-control form-control-sm @error('nomor') is-invalid @enderror"
                               placeholder="0812 3456 7890" maxlength="30" required>
                        @error('nomor')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-sm-3 d-grid">
                        <button type="submit" class="btn btn-gold btn-sm">
                            <i class="fas fa-plus me-1"></i> Daftarkan
                        </button>
                    </div>
                </form>

                @if ($penerima->isEmpty())
                    <div class="alert alert-secondary mb-0">
                        Belum ada nomor yang didaftarkan.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Penerima</th>
                                    <th>Status</th>
                                    <th>Kirim terakhir</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($penerima as $p)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $p->nama ?: '(tanpa nama)' }}</div>
                                            <div class="text-muted small">{{ $p->nomorRapi() }}</div>
                                            @if ($p->username)
                                                <div class="text-muted" style="font-size: 11px;">
                                                    &commat;{{ $p->username }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if (! $p->terkonfirmasi())
                                                {{-- Belum ada chat id, jadi belum bisa dikirimi
                                                     apa pun. Dibedakan dari "Nonaktif" karena
                                                     yang perlu dikerjakan sama sekali berbeda:
                                                     yang ini menunggu orangnya, bukan menunggu
                                                     keputusan pengelola. --}}
                                                <span class="badge bg-warning-subtle text-warning-emphasis">
                                                    Menunggu konfirmasi
                                                </span>
                                            @elseif ($p->aktif)
                                                <span class="badge bg-success-subtle text-success-emphasis">Aktif</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            @if ($p->terakhir_kirim_pada)
                                                {{ $p->terakhir_kirim_pada
                                                    ->timezone(config('waktu.zona', 'Asia/Jakarta'))
                                                    ->locale(config('waktu.lokal', 'id'))
                                                    ->translatedFormat('d M Y, H.i') }}
                                                @if ($p->galat_terakhir)
                                                    <div class="text-danger" style="font-size: 11px;">
                                                        {{ $p->galat_terakhir }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="text-muted">&mdash;</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form action="{{ route('admin.telegram.aktif', $p) }}" method="POST"
                                                  class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                    {{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.telegram.hapus', $p) }}" method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Hapus nomor ini dari daftar? Harus didaftarkan dari awal kalau suatu saat dibutuhkan lagi.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- -------------------------------------------------------------------
         Cara mendaftar
    -------------------------------------------------------------------- --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #f0c040 !important;">
            <div class="card-body">
                <h6 class="fw-bold mb-2">Cara menambah penerima</h6>

                {{-- Keterangan ini ada karena pertanyaan pertama yang selalu muncul
                     adalah "masukkan nomor Telegram-nya di mana". Nomornya memang
                     didaftarkan di sini, tetapi itu belum cukup — bot tetap butuh
                     konfirmasi dari orangnya, dan itu aturan Telegram. --}}
                <div class="alert alert-warning small">
                    <strong>Mendaftarkan nomor saja belum cukup.</strong>
                    Bot Telegram tidak bisa mengirim ke nomor telepon. Orangnya harus
                    membuka botnya sekali dan menekan <strong>Bagikan nomor saya</strong> &mdash;
                    baru sesudah itu bot punya alamat untuk mengirim.
                </div>

                <ol class="small ps-3 mb-3">
                    <li class="mb-2">
                        Daftarkan nama dan nomor HP-nya di formulir sebelah kiri.
                    </li>
                    <li class="mb-2">
                        Minta orangnya membuka bot
                        @if ($namaBot)
                            <a href="https://t.me/{{ $namaBot }}" target="_blank" rel="noopener">
                                &commat;{{ $namaBot }}</a>
                        @else
                            <span class="text-muted">(nama bot muncul di sini setelah token terisi)</span>
                        @endif
                        lalu menekan <strong>Start</strong>.
                    </li>
                    <li class="mb-2">
                        Bot memunculkan tombol <strong>📱 Bagikan nomor saya</strong>.
                        Orangnya menekan itu.
                    </li>
                    <li>
                        Kalau nomornya cocok, bot membalas &ldquo;Terkonfirmasi&rdquo; dan
                        statusnya di daftar berubah dari &ldquo;Menunggu konfirmasi&rdquo;
                        jadi &ldquo;Aktif&rdquo;.
                    </li>
                </ol>

                <div class="alert alert-success small mb-3">
                    <strong>Nomornya dijamin Telegram, bukan diketik orangnya.</strong>
                    Tombol itu mengirimkan nomor yang terpasang pada akun Telegram-nya,
                    jadi tidak ada yang bisa mengaku-aku sebagai nomor orang lain &mdash;
                    termasuk dengan melampirkan kontak dari buku alamat, yang ditolak botnya.
                </div>

                {{-- Teks siap salin.
                     Ada karena pertanyaan yang selalu menyusul adalah "lalu saya
                     kirim apa ke orangnya". Tanpa ini, pengelola menyusun sendiri
                     penjelasannya tiap ada penerima baru — dan yang paling sering
                     terlupa justru langkah menekan tombol bagikan nomor, yang
                     tanpanya baris itu menggantung di "Menunggu konfirmasi". --}}
                @if ($namaBot)
                    <label class="form-label small fw-semibold mb-1">
                        Teks undangan &mdash; salin lalu kirim ke orangnya
                    </label>
                    <textarea id="undangan" class="form-control form-control-sm mb-2"
                              rows="8" readonly
                              style="font-size: 12px; resize: vertical;">{{ trim("Halo, nomor kamu sudah saya daftarkan untuk menerima notifikasi prospek UNSIA Story.

Tinggal konfirmasi sekali:
1. Buka https://t.me/{$namaBot}
2. Tekan tombol START
3. Tekan tombol \"Bagikan nomor saya\" yang muncul di bawah

Nanti botnya balas \"Terkonfirmasi\". Setelah itu tiap ada prospek masuk langsung dikirim ke Telegram kamu.

Catatan: tekan tombolnya, jangan melampirkan kontak dari buku alamat.") }}</textarea>

                    <button type="button" class="btn btn-outline-secondary btn-sm" id="salin-undangan">
                        <i class="fas fa-copy me-1"></i> Salin teks undangan
                    </button>
                @else
                    {{-- Teksnya DISEMBUNYIKAN, bukan ditampilkan dengan tempat kosong
                         untuk link.

                         Tombol salinnya dulu sekadar dimatikan, tetapi teksnya tetap
                         terbaca lengkap dan terlanjur disalin tangan — lalu terkirim
                         ke penerima dengan tulisan "[link bot menyusul]" di tempat
                         link, yang membuat penerimanya tidak bisa berbuat apa-apa.
                         Teks setengah jadi yang terlihat utuh lebih buruk daripada
                         tidak ada teks sama sekali. --}}
                    <div class="alert alert-secondary small mb-0">
                        <strong>Teks undangannya belum bisa dibuat.</strong>
                        Isinya harus memuat link bot, dan nama botnya dibaca langsung dari
                        Telegram &mdash; sekarang belum terbaca. Beresi peringatan di kartu
                        <em>Kesiapan</em> di atas lebih dulu.
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-2">Perintah di Telegram</h6>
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

                    <dt><code>/stop</code></dt>
                    <dd class="text-muted">Berhenti menerima notifikasi di chat itu.</dd>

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

<script>
document.addEventListener('DOMContentLoaded', function () {
    var tombol = document.getElementById('salin-undangan');
    var kotak = document.getElementById('undangan');

    if (! tombol || ! kotak) {
        return;
    }

    tombol.addEventListener('click', function () {
        // select() lebih dulu, baru clipboard API. navigator.clipboard tidak ada
        // di halaman yang dibuka lewat http biasa, dan panel ini kadang dibuka
        // dari jaringan lokal saat menguji — tanpa jalur cadangan, tombolnya
        // mati tanpa pesan apa pun.
        kotak.select();
        kotak.setSelectionRange(0, 99999);

        var selesai = function () {
            tombol.innerHTML = '<i class="fas fa-check me-1"></i> Tersalin';
            setTimeout(function () {
                tombol.innerHTML = '<i class="fas fa-copy me-1"></i> Salin teks undangan';
            }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(kotak.value).then(selesai, function () {
                document.execCommand('copy');
                selesai();
            });

            return;
        }

        document.execCommand('copy');
        selesai();
    });
});
</script>
@endsection

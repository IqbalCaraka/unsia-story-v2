@extends('layouts.app')

@section('title', config('brosur.judul') . ' - Lihat & Download | UNSIA Story')
@section('description', 'Baca brosur Universitas Siber Asia 2026 langsung di halaman ini — program studi, biaya kuliah, dan jalur pendaftaran. Bisa diunduh dan dibagikan.')
@section('keywords', 'brosur unsia, brosur universitas siber asia, download brosur unsia 2026, biaya kuliah unsia')

@section('styles')
<style>
.brosur-layar { max-width: 920px; margin: 0 auto; }

.brosur-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}

.brosur-judul { font-weight: 800; color: #0d1b2a; font-size: 17px; margin: 0; }
.brosur-sub { color: #6c7a90; font-size: 13px; margin: 2px 0 0; }
.brosur-aksi { display: flex; align-items: center; gap: 8px; }

.brosur-tombol {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    border: 1px solid #dfe5ef;
    background: #fff;
    color: #0d1b2a;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color .2s ease;
}

.brosur-tombol:hover { background: #f1f4fa; color: #0d1b2a; }
.brosur-tombol-utama { background: #f0c040; border-color: #f0c040; }
.brosur-tombol-utama:hover { background: #d9a92e; color: #0d1b2a; }

/* ISI BROSUR PUNYA GULUNGANNYA SENDIRI.
   Tanpa tinggi tetap, menggulung brosur berarti menggulung seluruh halaman —
   navbar dan footer ikut lewat, dan brosurnya tidak pernah diam di tempat. */
.brosur-isi {
    background: #eef2fa;
    border-radius: 14px;
    padding: 12px;
    height: 78vh;
    min-height: 420px;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
}

.brosur-halaman {
    display: block;
    width: 100%;
    height: auto;
    margin: 0 auto 12px;
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 2px 14px rgba(13, 27, 42, .13);
}

.brosur-halaman:last-child { margin-bottom: 0; }

.brosur-kabar { text-align: center; padding: 70px 20px; color: #6c7a90; font-size: 14px; }
.brosur-kabar i { display: block; font-size: 30px; margin-bottom: 12px; color: #aab4c4; }
.brosur-kabar a { color: #2c7aff; font-weight: 600; }
.brosur-maju { text-align: center; color: #8a95a5; font-size: 13px; padding: 10px 0; }

/* Pemberitahuan singkat setelah tautan disalin. */
.brosur-pesan {
    position: fixed;
    left: 50%;
    bottom: 26px;
    transform: translateX(-50%);
    background: #0d1b2a;
    color: #fff;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: 13px;
    z-index: 3000;
    box-shadow: 0 6px 20px rgba(13, 27, 42, .3);
}

/* MODE PENUH LAYAR — dipakai tombol perbesar di layar lebar, dan otomatis
   di ponsel. Navbar, hero, dan footer tetap ada di DOM, hanya tertutup. */
.brosur-layar.brosur-penuh {
    position: fixed;
    inset: 0;
    z-index: 2000;
    max-width: none;
    margin: 0;
    display: flex;
    flex-direction: column;
    background: #0d1b2a;
}

.brosur-layar.brosur-penuh .brosur-bar {
    margin: 0;
    padding: 10px 14px;
    background: #0d1b2a;
    border-bottom: 1px solid rgba(255, 255, 255, .1);
    flex-wrap: nowrap;
}

.brosur-layar.brosur-penuh .brosur-judul { color: #fff; font-size: 14px; }
.brosur-layar.brosur-penuh .brosur-sub { display: none; }

.brosur-layar.brosur-penuh .brosur-tombol {
    background: rgba(255, 255, 255, .12);
    border-color: transparent;
    color: #fff;
}

.brosur-layar.brosur-penuh .brosur-tombol:hover { background: rgba(255, 255, 255, .22); color: #fff; }
.brosur-layar.brosur-penuh .brosur-tombol-utama { background: #f0c040; color: #0d1b2a; }
.brosur-layar.brosur-penuh .brosur-tombol-utama:hover { background: #d9a92e; color: #0d1b2a; }

.brosur-layar.brosur-penuh .brosur-isi {
    flex: 1;
    height: auto;
    min-height: 0;
    background: #0d1b2a;
    border-radius: 0;
    padding: 8px;
}

.brosur-layar.brosur-penuh .brosur-kabar { color: #b8c4d4; }

/* Tombol melayang disembunyikan saat penuh layar: keduanya mengambang di atas
   brosur yang sedang dibaca, dan tombol brosurnya menunjuk balik ke sini. */
body.brosur-aktif > a[href*="wa.me"],
body.brosur-aktif > a[href*="brosur-unsia"] { display: none !important; }

@media (max-width: 768px) {
    /* Di ponsel tidak ada pilihan: brosur A4 tidak terbaca kalau harus berbagi
       ruang dengan navbar dan footer. Tombol perbesar pun tidak perlu. */
    .brosur-tombol-perbesar { display: none !important; }
    .brosur-tombol { padding: 8px 12px; font-size: 13px; }
    .brosur-tombol span { display: none; }
}
</style>
@endsection

@section('hero')
    @include('partials.page-hero', [
        'title' => config('brosur.judul'),
        'crumbs' => [config('brosur.judul') => null],
    ])
@endsection

@section('content')
<section style="padding: 50px 0 70px;">
    <div class="container">
        <div class="brosur-layar" data-brosur>

            <div class="brosur-bar">
                <div>
                    <p class="brosur-judul">{{ config('brosur.judul') }}</p>
                    <p class="brosur-sub">Program studi, biaya kuliah, dan jalur pendaftaran</p>
                </div>

                <div class="brosur-aksi">
                    {{-- Bagikan. Di ponsel memakai menu berbagi bawaan sistem; di
                         layar lebar menyalin tautannya ke papan klip. --}}
                    <button type="button" class="brosur-tombol" data-brosur-bagikan
                            data-tautan="{{ route('brosur') }}"
                            data-judul="{{ config('brosur.judul') }}"
                            title="Bagikan halaman ini">
                        <i class="fa-solid fa-share-nodes"></i>
                        <span>Bagikan</span>
                    </button>

                    <button type="button" class="brosur-tombol brosur-tombol-perbesar" data-brosur-perbesar
                            title="Baca penuh layar">
                        <i class="fa-solid fa-expand"></i>
                        <span>Penuh layar</span>
                    </button>

                    @if ($adaBerkas)
                        <a href="{{ asset(config('brosur.berkas')) }}"
                           download="{{ config('brosur.nama_unduhan') }}"
                           class="brosur-tombol brosur-tombol-utama"
                           title="Unduh brosur">
                            <i class="fa-solid fa-download"></i>
                            <span>Download</span>
                        </a>
                    @endif

                    {{-- Keluar dari mode penuh layar. Di ponsel ia kembali ke
                         beranda, sebab di sana penampilnya memang selalu penuh. --}}
                    <a href="{{ route('home') }}" class="brosur-tombol" data-brosur-tutup
                       aria-label="Tutup brosur">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                </div>
            </div>

            <div class="brosur-isi" data-brosur-isi
                 @if ($adaBerkas) data-berkas="{{ asset(config('brosur.berkas')) }}" @endif>

                @if (! $adaBerkas)
                    <div class="brosur-kabar">
                        <i class="fa-regular fa-file-excel"></i>
                        Brosurnya sedang tidak tersedia.
                        Silakan <a href="{{ route('minta-dihubungi') }}">minta dihubungi</a>
                        dan tim kami akan mengirimkannya langsung.
                    </div>
                @else
                    <div class="brosur-kabar" data-brosur-memuat>
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        Memuat brosur&hellip;
                    </div>

                    <noscript>
                        <div class="brosur-kabar">
                            Penampil brosur membutuhkan JavaScript.
                            <a href="{{ asset(config('brosur.berkas')) }}" download="{{ config('brosur.nama_unduhan') }}">Unduh brosurnya di sini</a>.
                        </div>
                    </noscript>
                @endif
            </div>

        </div>
    </div>
</section>
@endsection

@section('scripts')
@if ($adaBerkas)
    {{-- Dimuat hanya di halaman ini, dan hanya kalau berkasnya memang ada. --}}
    <script src="{{ config('brosur.pdfjs.skrip') }}"></script>
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
    var layar = document.querySelector('[data-brosur]');

    if (! layar) {
        return;
    }

    var isi = layar.querySelector('[data-brosur-isi]');
    var ponsel = window.matchMedia('(max-width: 768px)');

    // ---------- Penuh layar ----------

    function setPenuh(penuh) {
        layar.classList.toggle('brosur-penuh', penuh);
        document.body.classList.toggle('brosur-aktif', penuh);
        // Mengunci gulungan halaman di belakangnya, supaya menggulung di tepi
        // brosur tidak diam-diam menggeser halaman di baliknya.
        document.body.style.overflow = penuh ? 'hidden' : '';

        var ikon = layar.querySelector('[data-brosur-perbesar] i');

        if (ikon) {
            ikon.className = penuh ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
        }
    }

    // Di ponsel penampilnya penuh layar sejak awal, dan tetap begitu.
    setPenuh(ponsel.matches);
    ponsel.addEventListener('change', function (e) { setPenuh(e.matches); });

    var perbesar = layar.querySelector('[data-brosur-perbesar]');

    if (perbesar) {
        perbesar.addEventListener('click', function () {
            setPenuh(! layar.classList.contains('brosur-penuh'));
        });
    }

    var tutup = layar.querySelector('[data-brosur-tutup]');

    if (tutup) {
        tutup.addEventListener('click', function (e) {
            // Di layar lebar tombol ini keluar dari mode penuh layar, bukan
            // meninggalkan halaman. Di ponsel ia dibiarkan menuju beranda,
            // sebab di sana tidak ada mode lain untuk dituju.
            if (! ponsel.matches && layar.classList.contains('brosur-penuh')) {
                e.preventDefault();
                setPenuh(false);
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && ! ponsel.matches && layar.classList.contains('brosur-penuh')) {
            setPenuh(false);
        }
    });

    // ---------- Bagikan ----------

    var bagikan = layar.querySelector('[data-brosur-bagikan]');

    function pesan(teks) {
        var el = document.createElement('div');
        el.className = 'brosur-pesan';
        el.textContent = teks;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 2200);
    }

    if (bagikan) {
        bagikan.addEventListener('click', function () {
            var tautan = bagikan.dataset.tautan;

            // navigator.share hanya ada di ponsel dan menuntut konteks aman.
            // Di layar lebar jalurnya menyalin tautan.
            if (navigator.share) {
                navigator.share({ title: bagikan.dataset.judul, url: tautan }).catch(function () {});

                return;
            }

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(tautan).then(function () {
                    pesan('Tautan brosur disalin');
                }).catch(function () {
                    pesan(tautan);
                });

                return;
            }

            // Peramban lama atau situs tanpa HTTPS: tautannya ditampilkan saja
            // supaya masih bisa disalin manual.
            pesan(tautan);
        });
    }

    // ---------- Gambar halaman brosur ----------

    if (! isi || ! isi.dataset.berkas) {
        return;
    }

    var memuat = isi.querySelector('[data-brosur-memuat]');

    function kabar(teks) {
        isi.innerHTML = '<div class="brosur-kabar">' +
            '<i class="fa-regular fa-file-pdf"></i>' + teks +
            ' <a href="' + isi.dataset.berkas + '" download="{{ config('brosur.nama_unduhan') }}">Unduh brosurnya</a>.' +
            '</div>';
    }

    if (typeof pdfjsLib === 'undefined') {
        kabar('Penampil brosur gagal dimuat.');

        return;
    }

    pdfjsLib.GlobalWorkerOptions.workerSrc = @json(config('brosur.pdfjs.pekerja'));

    pdfjsLib.getDocument(isi.dataset.berkas).promise.then(function (pdf) {
        if (memuat) {
            memuat.remove();
        }

        var maju = document.createElement('div');
        maju.className = 'brosur-maju';
        isi.appendChild(maju);

        // Halaman digambar satu per satu, bukan serentak: menggambar semuanya
        // sekaligus membuat ponsel kelas bawah membeku, dan sebagian kehabisan
        // memori di tengah jalan.
        var ke = 1;

        function gambar() {
            if (ke > pdf.numPages) {
                maju.remove();

                return;
            }

            maju.textContent = 'Memuat halaman ' + ke + ' dari ' + pdf.numPages + '…';

            pdf.getPage(ke).then(function (halaman) {
                var kanvas = document.createElement('canvas');
                var lebar = isi.clientWidth - 24;
                var dasar = halaman.getViewport({ scale: 1 });
                // Kerapatan dibatasi 2 walau layarnya lebih rapat: di atas itu
                // kanvasnya membesar berlipat tanpa beda yang terlihat.
                var rapat = Math.min(window.devicePixelRatio || 1, 2);
                var tampak = halaman.getViewport({ scale: (lebar / dasar.width) * rapat });

                kanvas.width = tampak.width;
                kanvas.height = tampak.height;
                kanvas.className = 'brosur-halaman';
                kanvas.setAttribute('role', 'img');
                kanvas.setAttribute('aria-label', 'Brosur halaman ' + ke + ' dari ' + pdf.numPages);

                isi.insertBefore(kanvas, maju);

                halaman.render({ canvasContext: kanvas.getContext('2d'), viewport: tampak })
                    .promise
                    .then(function () { ke++; gambar(); })
                    .catch(function () { maju.remove(); });
            }).catch(function () { maju.remove(); });
        }

        gambar();
    }).catch(function () {
        kabar('Brosurnya gagal ditampilkan.');
    });
});
</script>
@endsection
